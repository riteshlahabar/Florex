<?php

declare(strict_types=1);

namespace Florex\Payments\Services;

use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Data\GatewayPayment;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Exceptions\PaymentGatewayException;
use Florex\Payments\Support\RazorpayConfig;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Razorpay's REST API over Laravel's HTTP client (no SDK package).
 *
 * The keys only ever go into the Authorization header. An exception carries
 * Razorpay's own error text and no previous exception, so no key can reach a
 * log through one.
 */
final class RazorpayGateway implements PaymentGateway
{
    private const string BASE_URL = 'https://api.razorpay.com/v1';

    private const int CONNECT_TIMEOUT_SECONDS = 5;

    private const int TIMEOUT_SECONDS = 10;

    /**
     * Razorpay captures by itself what is authorised within the first figure
     * (minutes; 12 is its minimum) and returns the rest after the second.
     */
    private const array CAPTURE = [
        'capture' => 'automatic',
        'capture_options' => [
            'automatic_expiry_period' => 12,
            'manual_expiry_period' => 7200,
            'refund_speed' => 'normal',
        ],
    ];

    public function createOrder(string $receipt, int $amountPaise): string
    {
        $response = $this->send('create an order', fn (PendingRequest $http): Response => $http->post('orders', [
            'amount' => $amountPaise,
            'currency' => self::CURRENCY,
            'receipt' => $receipt,
            'payment' => self::CAPTURE,
        ]), acceptBadRequest: true);

        // Razorpay refuses a receipt it has seen: an earlier answer was lost on
        // the way back, and the order it opened is still there to be paid.
        $orderId = $response->status() === 400
            ? $this->unpaidOrderFor($receipt, $amountPaise)
            : $response->json('id');

        if (! is_string($orderId) || $orderId === '') {
            throw $this->refusal('create an order', $response);
        }

        return $orderId;
    }

    public function fetchPayment(string $razorpayPaymentId): GatewayPayment
    {
        $response = $this->send('fetch a payment', fn (PendingRequest $http): Response => $http
            ->get('payments/'.rawurlencode($razorpayPaymentId)));

        return GatewayPayment::fromArray((array) $response->json());
    }

    public function paymentsForOrder(string $razorpayOrderId): array
    {
        $response = $this->send('list the payments of an order', fn (PendingRequest $http): Response => $http
            ->get('orders/'.rawurlencode($razorpayOrderId).'/payments'));

        return array_map(
            fn (mixed $entity): GatewayPayment => GatewayPayment::fromArray((array) $entity),
            array_values((array) $response->json('items', [])),
        );
    }

    public function refund(string $razorpayPaymentId, int $amountPaise, string $idempotencyKey): GatewayRefund
    {
        $response = $this->send('refund a payment', fn (PendingRequest $http): Response => $http
            ->withHeaders(['X-Refund-Idempotency' => $idempotencyKey])
            ->post('payments/'.rawurlencode($razorpayPaymentId).'/refund', [
                'amount' => $amountPaise,
                'speed' => 'normal',
            ]));

        return GatewayRefund::fromArray((array) $response->json());
    }

    /**
     * Only one nobody has paid: the customer never saw this order's id, so a
     * paid one belongs to something else that used the same receipt.
     */
    private function unpaidOrderFor(string $receipt, int $amountPaise): ?string
    {
        $response = $this->send('find an order', fn (PendingRequest $http): Response => $http
            ->get('orders', ['receipt' => $receipt]));

        foreach ((array) $response->json('items', []) as $order) {
            if (($order['receipt'] ?? null) === $receipt
                && ($order['amount'] ?? null) === $amountPaise
                && ($order['currency'] ?? null) === self::CURRENCY
                && ($order['status'] ?? null) === 'created') {
                return (string) $order['id'];
            }
        }

        return null;
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(string $operation, callable $call, bool $acceptBadRequest = false): Response
    {
        if (! RazorpayConfig::canCallGateway()) {
            throw PaymentGatewayException::notAvailable();
        }

        try {
            $response = $call(Http::baseUrl(self::BASE_URL)
                ->withBasicAuth(RazorpayConfig::keyId(), RazorpayConfig::keySecret())
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->acceptJson()
                ->asJson());
        } catch (ConnectionException) {
            throw PaymentGatewayException::unreachable($operation);
        }

        if ($response->successful() || ($acceptBadRequest && $response->status() === 400)) {
            return $response;
        }

        throw $this->refusal($operation, $response);
    }

    private function refusal(string $operation, Response $response): PaymentGatewayException
    {
        $reason = trim($response->json('error.code').' '.$response->json('error.description'));

        return PaymentGatewayException::refused($operation, $response->status(), $reason === '' ? 'no reason given' : mb_substr($reason, 0, 300));
    }
}
