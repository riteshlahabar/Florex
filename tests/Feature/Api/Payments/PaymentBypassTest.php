<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Orders\Actions\CancelOrderAction;
use Florex\Orders\Models\Order;
use Florex\Payments\Models\Payment;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Support\Facades\Log;

/**
 * RAZORPAY_BYPASS (D23): orders confirm without money until the keys arrive,
 * only by the server's own configuration, and never with a live key.
 */
class PaymentBypassTest extends PaymentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.razorpay' => ['enabled' => false, 'bypass' => true, 'key_id' => null, 'key_secret' => null, 'webhook_secret' => null]]);
    }

    public function test_an_order_is_confirmed_at_once_with_a_payment_marked_as_test(): void
    {
        [, $token, $variant] = $this->customerWithCart();
        $variant->forceFill(['stock' => 10])->save();

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.payment_methods.0.value', 'razorpay')
            ->assertJsonPath('data.payment_test_mode', true);

        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL))
            ->assertCreated()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment.required', false)
            ->assertJsonPath('data.payment.test_mode', true)
            ->assertJsonPath('data.payment.key_id', null)
            ->assertJsonPath('data.payment.razorpay_order_id', null)
            ->assertJsonPath('data.payment.expires_at', null)
            ->json('data.order_number');

        $payment = Payment::query()->sole();
        $this->assertSame(['test', 'bypass_'.$number, self::TOTAL], [$payment->method, $payment->razorpay_payment_id, $payment->amount_paise->paise]);
        $this->assertNotNull($payment->verified_at);
        $this->assertSame([9, 0], [(int) $variant->refresh()->stock, (int) $variant->reserved_stock]);
        $this->assertPaidOnce(Order::query()->sole());
        $this->assertSame([], $this->razorpay->requests);
    }

    public function test_refunding_a_test_payment_completes_without_razorpay(): void
    {
        [$order] = $this->placeOrder();

        app(CancelOrderAction::class)->handle($order, reason: 'Changed my mind');

        $this->assertSame(['cancelled', 'refunded'], [$order->refresh()->status->value, $order->payment_status->value]);
        $this->assertDatabaseHas('refunds', ['method' => 'test', 'status' => 'processed']);
        $this->assertSame([], $this->razorpay->requests);
    }

    public function test_nothing_a_client_sends_can_turn_it_on_or_use_it_later(): void
    {
        $this->razorpay = $this->razorpay::install();
        [$user, $token] = $this->customerWithCart();
        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL, ['bypass' => true, 'test_mode' => true, 'payment_status' => 'paid']))
            ->assertCreated()
            ->assertJsonPath('data.payment.required', true)
            ->assertJsonPath('data.payment.test_mode', false);
        $order = Order::query()->whereBelongsTo($user)->sole();

        // Switched on afterwards: Pay now still never records a payment.
        config(['services.razorpay.bypass' => true]);
        $this->asCustomer($token, 'POST', "orders/{$order->order_number}/pay")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ONLINE_PAYMENT_UNAVAILABLE');
        $this->assertUnpaid($order);
    }

    public function test_it_is_ignored_with_a_warning_when_the_key_is_live(): void
    {
        Log::spy();
        config(['services.razorpay.key_id' => 'rzp_live_abc', 'services.razorpay.key_secret' => 'fake-secret']);

        $this->assertFalse(RazorpayConfig::isBypassed());
        $this->assertFalse(RazorpayConfig::isOpen(), 'Not enabled: a live key alone opens nothing.');
        Log::shouldHaveReceived('warning')->once();

        [, $token] = $this->customerWithCart();
        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'ONLINE_PAYMENT_UNAVAILABLE');

        config(['services.razorpay.enabled' => true]);
        $this->assertTrue(RazorpayConfig::takesRealPayments());
        $this->assertSame(0, Payment::query()->count());
    }
}
