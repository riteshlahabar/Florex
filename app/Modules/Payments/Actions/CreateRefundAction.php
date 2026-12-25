<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Jobs\SendRefundJob;
use Florex\Payments\Models\Payment;
use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\RefundRepository;
use Florex\Payments\Support\RefundableAmount;

/**
 * The one place a refund starts. Records a pending refund of all that is left of
 * a payment and queues it to be sent after the commit, so a rolled-back
 * transaction refunds nobody. Null when nothing is left.
 *
 * The caller has locked the payment's row in its transaction: that is what stops
 * two requests from both finding the money still there.
 */
class CreateRefundAction
{
    public function __construct(private readonly RefundRepository $refunds) {}

    /**
     * @param  int|null  $adminId  the member of staff who asked; null for a customer or the system
     */
    public function handle(Payment $lockedPayment, string $reason, ?int $adminId): ?Refund
    {
        $left = RefundableAmount::of($lockedPayment->load('refunds'));

        if ($lockedPayment->verified_at === null || $left->isZero()) {
            return null;
        }

        $refund = $this->refunds->createPending($lockedPayment, $left, $reason, $adminId);

        // Cash from an old COD order was never Razorpay's to return.
        if ($lockedPayment->method !== Payment::METHOD_CASH) {
            SendRefundJob::dispatch($refund->id)->afterCommit();
        }

        return $refund;
    }
}
