<?php

declare(strict_types=1);

namespace Florex\Payments\Contracts;

use Florex\Payments\Data\GatewayPayment;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Exceptions\PaymentGatewayException;

/**
 * What FLOREX asks of Razorpay. Every call is a network call: never make one
 * inside a database transaction or while holding a row lock.
 */
interface PaymentGateway
{
    public const string CURRENCY = 'INR';

    /**
     * Opens an order the customer can pay, captured automatically. Asking twice
     * for one receipt returns the same order.
     *
     * @return string the Razorpay order id
     *
     * @throws PaymentGatewayException
     */
    public function createOrder(string $receipt, int $amountPaise): string;

    /**
     * @throws PaymentGatewayException
     */
    public function fetchPayment(string $razorpayPaymentId): GatewayPayment;

    /**
     * Every attempt made on a Razorpay order.
     *
     * @return array<int, GatewayPayment>
     *
     * @throws PaymentGatewayException
     */
    public function paymentsForOrder(string $razorpayOrderId): array;

    /**
     * @param  string  $idempotencyKey  the same key never refunds twice
     *
     * @throws PaymentGatewayException
     */
    public function refund(string $razorpayPaymentId, int $amountPaise, string $idempotencyKey): GatewayRefund;
}
