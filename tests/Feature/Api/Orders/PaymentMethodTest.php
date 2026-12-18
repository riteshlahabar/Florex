<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderPaymentLabel;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Which payment methods the app is offered, what placement refuses, and how the
 * payment of a placed order reads to the customer.
 */
class PaymentMethodTest extends OrderTestCase
{
    /**
     * @param  array<int, string>  $expected
     */
    #[DataProvider('availability')]
    public function test_the_quote_lists_only_the_methods_that_can_be_used(bool $keys, bool $cod, array $expected): void
    {
        $this->setAvailable($keys, $cod);
        [, $token] = $this->customerWithCart();

        $methods = $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->json('data.payment_methods');

        $this->assertSame($expected, array_column($methods, 'value'));
        foreach ($methods as $method) {
            $this->assertSame(PaymentMethod::from($method['value'])->label(), $method['label']);
        }
    }

    /**
     * @return array<string, array{0: bool, 1: bool, 2: array<int, string>}>
     */
    public static function availability(): array
    {
        return [
            'both' => [true, true, ['razorpay', 'cod']],
            'cash only' => [false, true, ['cod']],
            'online only' => [true, false, ['razorpay']],
            'none' => [false, false, []],
        ];
    }

    public function test_a_cod_order_waits_for_florex_with_its_stock_reserved(): void
    {
        $this->setAvailable(keys: false, cod: true);
        [, $token, $variant] = $this->customerWithCart(79500, 2);
        $variant->forceFill(['stock' => 10])->save();

        $number = $this->place($token, 164000, ['payment_method' => 'cod'])
            ->assertCreated()
            ->assertJsonPath('data.is_awaiting_confirmation', true)
            ->assertJsonPath('data.is_awaiting_payment', false)
            ->assertJsonPath('data.payment_method_label', 'Cash on delivery')
            ->assertJsonPath('data.payment_status_label', 'Pay cash on delivery')
            ->json('data.order_number');

        $this->assertDatabaseHas('orders', [
            'order_number' => $number,
            'status' => 'awaiting_confirmation',
            'payment_status' => 'pending',
            'payment_method' => 'cod',
        ]);
        $this->assertSame([10, 2], [(int) $variant->refresh()->stock, (int) $variant->reserved_stock]);
        $this->assertDatabaseCount('payments', 0);

        $this->asCustomer($token, 'GET', 'orders')
            ->assertOk()
            ->assertJsonPath('data.0.payment_method', 'cod')
            ->assertJsonPath('data.0.payment_method_label', 'Cash on delivery')
            ->assertJsonPath('data.0.payment_status_label', 'Pay cash on delivery');
    }

    /**
     * @param  array<string, string>  $choice
     */
    #[DataProvider('onlineChoices')]
    public function test_an_online_order_is_refused_without_keys_and_holds_nothing(array $choice): void
    {
        $this->setAvailable(keys: false, cod: true);
        [, $token, $variant] = $this->customerWithCart();

        $message = $this->place($token, 84500, $choice)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ONLINE_PAYMENT_UNAVAILABLE')
            ->json('error.errors.payment_method.0');

        $this->assertStringContainsString('Online payment is not available yet', $message);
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

    public function test_cod_is_refused_when_switched_off(): void
    {
        $this->setAvailable(keys: true, cod: false);
        [, $token, $variant] = $this->customerWithCart();

        $this->place($token, 84500, ['payment_method' => 'cod'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'COD_UNAVAILABLE')
            ->assertJsonPath('error.errors.payment_method.0', 'Cash on delivery is not available right now. Please pay online.');

        $this->assertNothingHeld((int) $variant->refresh()->reserved_stock);
    }

    public function test_with_no_method_open_the_refusal_never_suggests_another_one(): void
    {
        $this->setAvailable(keys: false, cod: false);
        [, $token] = $this->customerWithCart();

        foreach (['cod', 'razorpay'] as $method) {
            $this->place($token, 84500, ['payment_method' => $method])
                ->assertStatus(422)
                ->assertJsonPath('error.message', 'No payment method is open at the moment. Please contact FLOREX.');
        }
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

    private function setAvailable(bool $keys, bool $cod): void
    {
        $this->setRazorpayKeys($keys ? 'rzp_test_fake' : null, $keys ? 'fake-secret' : null);
        $this->setSettings([PlaceOrderAction::COD_SETTING => $cod ? '1' : '0']);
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
