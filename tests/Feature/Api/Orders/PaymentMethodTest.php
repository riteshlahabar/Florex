<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderPaymentLabel;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every order is prepaid through Razorpay (rule 3): what the app is offered,
 * what placement refuses, and how the payment of an order reads to the
 * customer - including one placed as COD before that was removed.
 */
class PaymentMethodTest extends OrderTestCase
{
    public function test_the_quote_offers_razorpay_and_nothing_until_it_is_set_up(): void
    {
        [, $token] = $this->customerWithCart();

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.payment_methods', [['value' => 'razorpay', 'label' => 'Online (Razorpay)']]);

        $this->setRazorpayKeys(null, null);

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.payment_methods', [])
            ->assertJsonPath('data.payment_test_mode', false);
    }

    public function test_a_placed_order_waits_for_its_payment_with_its_stock_reserved(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500, 2);
        $variant->forceFill(['stock' => 10])->save();

        $number = $this->place($token, 164000, ['payment_method' => 'razorpay'])
            ->assertCreated()
            ->assertJsonPath('data.is_awaiting_confirmation', false)
            ->assertJsonPath('data.is_awaiting_payment', true)
            ->assertJsonPath('data.payment_method_label', 'Online (Razorpay)')
            ->assertJsonPath('data.payment_status_label', 'Payment pending')
            ->json('data.order_number');

        $this->assertDatabaseHas('orders', [
            'order_number' => $number,
            'status' => 'awaiting_confirmation',
            'payment_status' => 'pending',
            'payment_method' => 'razorpay',
        ]);
        $this->assertSame([10, 2], [(int) $variant->refresh()->stock, (int) $variant->reserved_stock]);
        // A Razorpay order to pay, not a payment.
        $this->assertDatabaseHas('payments', ['status' => 'created', 'razorpay_payment_id' => null, 'verified_at' => null]);
    }

    public function test_an_old_cod_order_still_opens_in_the_app(): void
    {
        [$user, $token] = $this->customerWithToken();
        $order = Order::factory()->create(['user_id' => $user->id, 'payment_method' => PaymentMethod::Cod]);

        $this->asCustomer($token, 'GET', 'orders')
            ->assertOk()
            ->assertJsonPath('data.0.payment_method', 'cod')
            ->assertJsonPath('data.0.payment_method_label', 'Cash on delivery');
        $this->asCustomer($token, 'GET', "orders/{$order->order_number}")
            ->assertOk()
            ->assertJsonPath('data.is_awaiting_payment', false)
            ->assertJsonPath('data.payment_method_label', 'Cash on delivery')
            ->assertJsonPath('data.payment_status_label', 'Pay cash on delivery');
    }

    /**
     * @param  array<string, string>  $choice
     */
    #[DataProvider('onlineChoices')]
    public function test_an_online_order_is_refused_without_keys_and_holds_nothing(array $choice): void
    {
        $this->setRazorpayKeys(null, null);
        [, $token, $variant] = $this->customerWithCart();

        $this->place($token, 84500, $choice)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ONLINE_PAYMENT_UNAVAILABLE')
            ->assertJsonPath('error.errors.payment_method.0', 'No payment method is open at the moment. Please contact FLOREX.');

        $this->assertNothingHeld((int) $variant->refresh()->reserved_stock);
    }

    /**
     * @return array<string, array{0: array<string, string>}>
     */
    public static function onlineChoices(): array
    {
        return [
            'razorpay chosen' => [['payment_method' => 'razorpay']],
            'an old app that sends no method' => [[]],
        ];
    }

    public function test_cod_is_a_validation_error_and_holds_nothing(): void
    {
        [, $token, $variant] = $this->customerWithCart();

        $this->place($token, 84500, ['payment_method' => 'cod'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonPath('error.errors.payment_method.0', 'Orders are paid online. Please choose online payment.');

        $this->assertNothingHeld((int) $variant->refresh()->reserved_stock);
    }

    #[DataProvider('paymentWording')]
    public function test_the_payment_reads_in_words(string $method, OrderStatus $status, PaymentStatus $payment, string $expected): void
    {
        $order = new Order;
        $order->forceFill(['payment_method' => $method, 'status' => $status, 'payment_status' => $payment]);

        $this->assertSame($expected, OrderPaymentLabel::for($order));
    }

    /**
     * @return array<string, array{0: string, 1: OrderStatus, 2: PaymentStatus, 3: string}>
     */
    public static function paymentWording(): array
    {
        return [
            'cash still to pay' => ['cod', OrderStatus::Dispatched, PaymentStatus::Pending, 'Pay cash on delivery'],
            'cash collected' => ['cod', OrderStatus::Delivered, PaymentStatus::Paid, 'Paid'],
            'cash order cancelled' => ['cod', OrderStatus::Cancelled, PaymentStatus::Pending, 'No payment taken'],
            'online waiting' => ['razorpay', OrderStatus::AwaitingConfirmation, PaymentStatus::Pending, 'Payment pending'],
            'online expired' => ['razorpay', OrderStatus::Expired, PaymentStatus::Pending, 'No payment taken'],
            'failed' => ['razorpay', OrderStatus::AwaitingConfirmation, PaymentStatus::Failed, 'Payment failed'],
            'refund pending' => ['razorpay', OrderStatus::Cancelled, PaymentStatus::RefundPending, 'Refund pending'],
            'partly refunded' => ['razorpay', OrderStatus::Cancelled, PaymentStatus::PartiallyRefunded, 'Partially refunded'],
            'refunded' => ['razorpay', OrderStatus::Cancelled, PaymentStatus::Refunded, 'Refunded'],
        ];
    }

    /**
     * @param  array<string, string>  $choice
     */
    private function place(string $token, int $total, array $choice): TestResponse
    {
        return $this->asCustomer($token, 'POST', 'orders', $this->orderPayload($total, $choice));
    }

    private function assertNothingHeld(int $reservedStock): void
    {
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, (int) DB::table('slot_bookings')->sum('booked_count'));
        $this->assertSame(0, $reservedStock);
    }
}
