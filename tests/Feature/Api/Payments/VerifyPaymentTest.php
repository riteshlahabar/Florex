<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Payments\Models\Payment;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * POST /payments/verify: an order is paid only when the signature is right and
 * Razorpay itself says the full amount was captured (rule 3).
 */
class VerifyPaymentTest extends PaymentTestCase
{
    public function test_a_captured_payment_confirms_the_order_once_however_often_it_is_reported(): void
    {
        [$order, $token] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));

        $this->verify($token, $payment)
            ->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.is_awaiting_payment', false);
        $calls = count($this->razorpay->requests);
        $this->verify($token, $payment)->assertOk()->assertJsonPath('data.payment_status', 'paid');

        $this->assertCount($calls, $this->razorpay->requests, 'A repeat needs no gateway call.');
        $this->assertPaidOnce($order);
        $row = Payment::query()->sole();
        $this->assertSame([$payment['id'], 'captured', 'upi'], [$row->razorpay_payment_id, $row->status->value, $row->method]);

        $this->asCustomer($token, 'GET', "payments/{$order->order_number}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'order_number' => $order->order_number,
                'status' => 'confirmed',
                'status_label' => 'Confirmed by FLOREX',
                'payment_status' => 'paid',
                'payment_status_label' => 'Paid',
                'is_awaiting_payment' => false,
            ]]);
    }

    public function test_a_wrong_signature_leaves_the_order_unpaid_and_never_logs_a_secret(): void
    {
        Log::spy();
        [$order, $token] = $this->placeOrder();

        $this->verify($token, $this->razorpay->pay($this->razorpayOrderId($order)), str_repeat('a', 64))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PAYMENT_VERIFICATION_FAILED');

        $this->assertUnpaid($order);
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => ! str_contains((string) json_encode($context), 'fake-secret')
                && ! str_contains((string) json_encode($context), 'aaaa'),
        );
    }

    public function test_no_signature_is_valid_while_the_key_secret_is_blank(): void
    {
        [$order, $token] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));
        $this->setRazorpayKeys('rzp_test_fake', '');

        $this->verify($token, $payment, hash_hmac('sha256', $payment['order_id'].'|'.$payment['id'], ''))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PAYMENT_VERIFICATION_FAILED');

        $this->assertUnpaid($order);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('paymentsThatDoNotPay')]
    public function test_a_signed_payment_that_does_not_pay_the_order_is_refused(array $overrides, string $code): void
    {
        [$order, $token] = $this->placeOrder();

        $this->verify($token, $this->razorpay->pay($this->razorpayOrderId($order), $overrides))
            ->assertStatus(422)
            ->assertJsonPath('error.code', $code);

        $this->assertUnpaid($order);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function paymentsThatDoNotPay(): array
    {
        return [
            'too little' => [['amount' => 100], 'PAYMENT_VERIFICATION_FAILED'],
            'another currency' => [['currency' => 'USD'], 'PAYMENT_VERIFICATION_FAILED'],
            'failed' => [['status' => 'failed'], 'PAYMENT_VERIFICATION_FAILED'],
            'not captured yet' => [['status' => 'authorized'], 'PAYMENT_PENDING'],
        ];
    }

    public function test_a_signed_payment_waits_while_razorpay_cannot_be_asked(): void
    {
        [$order, $token] = $this->placeOrder();
        $payment = $this->razorpay->pay($this->razorpayOrderId($order));
        $this->razorpay->isDown = true;

        $this->verify($token, $payment)->assertStatus(422)->assertJsonPath('error.code', 'PAYMENT_PENDING');
        $this->assertUnpaid($order);

        $this->webhook('payment.captured', ['payment' => $payment])->assertOk();
        $this->assertPaidOnce($order);
    }

    public function test_the_ids_must_look_like_razorpay_ids(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'payments/verify', [
            'razorpay_order_id' => 'order_1/../x',
            'razorpay_payment_id' => "pay_1\n",
        ])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['errors' => ['razorpay_order_id', 'razorpay_signature']]]);
    }
}
