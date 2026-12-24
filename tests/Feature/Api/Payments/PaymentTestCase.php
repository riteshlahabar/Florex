<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Payments;

use Florex\Customers\Models\User;
use Florex\Orders\Models\Order;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Api\Orders\OrderTestCase;
use Tests\Support\FakeRazorpay;

/**
 * Orders placed through the API against a fake Razorpay, and the webhook as
 * Razorpay sends it.
 */
abstract class PaymentTestCase extends OrderTestCase
{
    protected const int TOTAL = 84500;

    /**
     * @return array{0: Order, 1: string, 2: User} the unpaid order, its customer's token, the customer
     */
    protected function placeOrder(): array
    {
        [$user, $token] = $this->customerWithCart();
        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(self::TOTAL))
            ->assertCreated()
            ->json('data.order_number');

        return [Order::query()->where('order_number', $number)->sole(), $token, $user];
    }

    protected function razorpayOrderId(Order $order): string
    {
        return (string) $order->payments()->sole()->razorpay_order_id;
    }

    /**
     * @param  array<string, mixed>  $payment  as Razorpay reports it
     */
    protected function verify(string $token, array $payment, ?string $signature = null): TestResponse
    {
        return $this->asCustomer($token, 'POST', 'payments/verify', [
            'razorpay_order_id' => $payment['order_id'],
            'razorpay_payment_id' => $payment['id'],
            'razorpay_signature' => $signature ?? FakeRazorpay::signature($payment['order_id'], $payment['id']),
        ]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $entities  payment and/or refund
     */
    protected function webhook(string $type, array $entities, string $eventId = 'evt_1', ?string $secret = FakeRazorpay::WEBHOOK_SECRET): TestResponse
    {
        // Spaced and with a raw slash, unlike what PHP would encode: a signature
        // checked against a re-encoded body fails on it.
        $body = '{ "entity": "event", "event": "'.$type.'", "url": "https://x/y", "payload": '
            .json_encode(array_map(fn (array $entity): array => ['entity' => $entity], $entities)).' }';

        return $this->call('POST', $this->url('webhooks/razorpay'), server: [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_EVENT_ID' => $eventId,
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, (string) $secret),
        ], content: $body);
    }

    protected function assertUnpaid(Order $order): void
    {
        $order->refresh();
        $this->assertSame('awaiting_confirmation', $order->status->value);
        $this->assertNotSame('paid', $order->payment_status->value);
        $this->assertSame(0, $order->payments()->whereNotNull('verified_at')->count());
    }

    protected function assertPaidOnce(Order $order): void
    {
        $order->refresh();
        $this->assertSame(['confirmed', 'paid'], [$order->status->value, $order->payment_status->value]);
        $this->assertSame(1, $order->payments()->whereNotNull('verified_at')->count());
        $this->assertSame(1, $order->statusHistory()->where('to_status', 'confirmed')->count());
    }
}
