<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Models\User;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Payment;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * What the app gets to open Razorpay with - after placing an order, and from
 * Pay now while the order still waits for its payment.
 */
class PlacementPaymentTest extends PaymentTestCase
{
    public function test_placing_an_order_opens_a_razorpay_order_for_its_exact_amount(): void
    {
        $this->setSettings(['brand.name' => 'FLOREX Nashik']);
        [$user, $token] = $this->customerWithCart();

        $response = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL))->assertCreated();
        $order = Order::query()->sole();

        $response->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonPath('data.payment', [
                'required' => true,
                'test_mode' => false,
                'gateway' => 'razorpay',
                'key_id' => 'rzp_test_fake',
                'razorpay_order_id' => $this->razorpayOrderId($order),
                'amount_paise' => self::TOTAL,
                'currency' => 'INR',
                'order_number' => $order->order_number,
                'name' => 'FLOREX Nashik',
                'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => '+91'.$user->phone],
                'expires_at' => $order->placed_at->addMinutes(15)->toAtomString(),
            ]);

        $sent = $this->razorpay->requests[0]->data();
        $this->assertSame([self::TOTAL, 'INR', $order->order_number], [$sent['amount'], $sent['currency'], $sent['receipt']]);
        $this->assertSame('automatic', $sent['payment']['capture']);
        $this->assertStringNotContainsString('fake-secret', (string) $response->getContent());
        $this->assertUnpaid($order);
    }

    public function test_an_order_is_still_placed_when_razorpay_is_down_and_pay_now_opens_it_later(): void
    {
        $this->razorpay->isDown = true;
        [, $token] = $this->customerWithCart();

        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL))
            ->assertCreated()
            ->assertJsonPath('data.is_awaiting_payment', true)
            ->assertJsonPath('data.payment.required', true)
            ->assertJsonPath('data.payment.razorpay_order_id', null)
            ->json('data.order_number');
        $this->assertSame(0, Payment::query()->count());

        $this->razorpay->isDown = false;
        $this->asCustomer($token, 'POST', "orders/{$number}/pay")
            ->assertOk()
            ->assertJsonPath('data.order_number', $number)
            ->assertJsonPath('data.payment.razorpay_order_id', Payment::query()->sole()->razorpay_order_id);
    }

    public function test_paying_again_reuses_the_open_razorpay_order(): void
    {
        [$order, $token] = $this->placeOrder();
        $first = $this->razorpayOrderId($order);
        $this->webhook('payment.failed', ['payment' => $this->razorpay->pay($first, ['status' => 'failed'])])->assertOk();

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/pay")
            ->assertOk()
            ->assertJsonPath('data.payment_status', 'failed')
            ->assertJsonPath('data.payment.razorpay_order_id', $first);

        $this->assertSame(1, Payment::query()->count());
        $this->assertCount(1, $this->razorpay->orders);
    }

    public function test_a_razorpay_order_whose_answer_was_lost_is_found_by_its_receipt(): void
    {
        [$order, $token] = $this->placeOrder();
        $opened = $this->razorpayOrderId($order);
        Payment::query()->delete();

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/pay")
            ->assertOk()
            ->assertJsonPath('data.payment.razorpay_order_id', $opened);
    }

    public function test_pay_now_finds_a_payment_that_went_unnoticed_instead_of_asking_again(): void
    {
        [$order, $token] = $this->placeOrder();
        $this->razorpay->pay($this->razorpayOrderId($order));

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/pay")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment.required', false)
            ->assertJsonPath('data.payment.razorpay_order_id', null);

        $this->assertPaidOnce($order);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    #[DataProvider('unpayableOrders')]
    public function test_pay_now_says_why_an_order_cannot_be_paid(array $state, string $code): void
    {
        [$user, $token] = $this->customerWithToken();
        $order = Order::factory()->create(['user_id' => $user->id, ...$state]);

        if ($code === 'ORDER_EXPIRED' && ! isset($state['status'])) {
            $order->forceFill(['placed_at' => now()->subMinutes(16)])->save();
        }

        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/pay")
            ->assertStatus(422)
            ->assertJsonPath('error.code', $code);

        $this->assertSame([], $this->razorpay->requests);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function unpayableOrders(): array
    {
        return [
            'expired' => [['status' => OrderStatus::Expired], 'ORDER_EXPIRED'],
            'out of time, not swept yet' => [[], 'ORDER_EXPIRED'],
            'cancelled' => [['status' => OrderStatus::Cancelled], 'ORDER_CANCELLED'],
            'paid' => [['status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Paid], 'ORDER_ALREADY_PAID'],
            'old cod order' => [['payment_method' => PaymentMethod::Cod], 'ORDER_NOT_PAYABLE'],
        ];
    }

    public function test_payment_endpoints_are_closed_to_guests_strangers_and_unapproved_customers(): void
    {
        [$order, $token, $owner] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));
        [, $stranger] = $this->customerWithToken();
        $pay = "orders/{$order->order_number}/pay";
        $status = "payments/{$order->order_number}";

        $this->asCustomer($stranger, 'POST', $pay)->assertNotFound();
        $this->asCustomer($stranger, 'GET', $status)->assertNotFound();
        $this->verify($stranger, $payment)->assertNotFound();

        $this->flushHeaders();
        $this->postJson($this->url($pay))->assertUnauthorized();
        $this->getJson($this->url($status))->assertUnauthorized();
        $this->postJson($this->url('payments/verify'))->assertUnauthorized();

        User::query()->whereKey($owner->id)->update(['approval_status' => ApprovalStatus::Pending]);
        $this->asCustomer($token, 'POST', $pay)->assertForbidden()->assertJsonPath('error.code', 'APPROVAL_REQUIRED');
        $this->asCustomer($token, 'GET', $status)->assertForbidden();
        $this->verify($token, $payment)->assertForbidden();

        $this->assertUnpaid($order);
    }
}
