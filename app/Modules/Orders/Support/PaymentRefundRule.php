<?php

declare(strict_types=1);

namespace Florex\Orders\Support;

use Florex\Orders\Enums\OrderStatus;
use Florex\Payments\Models\Payment;
use Florex\Payments\Support\RefundableAmount;

/**
 * Whether staff may refund a payment by itself: money FLOREX still holds for an
 * order that will not be delivered. That is a payment that arrived after its
 * order ended, or one whose refund failed.
 *
 * An order still going is refunded by cancelling it, which also gives back its
 * slot and stock. One definition for the button and for RefundPaymentAction.
 */
final class PaymentRefundRule
{
    /**
     * Why the payment cannot be refunded, in words for staff; null when it can.
     * Reads the payment's order and refunds.
     */
    public static function refusal(Payment $payment): ?string
    {
        return match (true) {
            $payment->verified_at === null => 'No money was received for this payment, so there is nothing to refund.',
            $payment->isCash() => 'This was cash on an old order. It cannot be returned through Razorpay.',
            RefundableAmount::of($payment)->isZero() => 'This payment is already refunded, or its refund is on the way.',
            ! in_array($payment->order?->status, OrderStatus::undeliveredEndStatuses(), true) => 'To refund an order that is still going, cancel the order. A delivered order is not refunded here.',
            default => null,
        };
    }

    private function __construct() {}
}
