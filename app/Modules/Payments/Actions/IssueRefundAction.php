<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Repositories\RefundRepository;

/**
 * Called by Orders when a paid order is rejected or cancelled.
 *
 * The amount comes from the recorded payment, never recalculated from the cart,
 * and the call is idempotent per payment so a retried rejection cannot refund
 * twice. An order with no verified payment has nothing to refund and returns
 * null rather than failing the rejection.
 *
 * The gateway call itself lands with the rest of Razorpay in phase 2; until the
 * keys arrive this records the refund as pending so no paid rejection is ever
 * silently dropped.
 */
class IssueRefundAction
{
    public function __construct(
        private readonly PaymentRepository $payments,
        private readonly RefundRepository $refunds,
    ) {}

    public function handle(int $orderId, string $reason): ?Refund
    {
        $payment = $this->payments->findVerifiedForOrder($orderId);

        if ($payment === null) {
            return null;
        }

        if ($this->refunds->existsForPayment($payment->id)) {
            return null;
        }

        return $this->refunds->createPending($payment, $payment->amount_paise, $reason);
    }
}
