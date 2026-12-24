<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Jobs\SendRefundJob;
use Florex\Payments\Models\Payment;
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
 * This only records the refund as pending, inside the caller's transaction. A
 * job queued for after the commit sends it to Razorpay, so a rolled-back
 * cancellation refunds nobody. Cash from an old COD order is never sent.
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

        $refund = $this->refunds->createPending($payment, $payment->amount_paise, $reason);

        if ($payment->method !== Payment::METHOD_CASH) {
            SendRefundJob::dispatch($refund->id)->afterCommit();
        }

        return $refund;
    }
}
