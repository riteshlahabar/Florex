<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Orders\Actions\MarkOrderRefundedAction;
use Florex\Payments\Data\GatewayRefund;
use Florex\Payments\Enums\PaymentStatus;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\PaymentRepository;
use Florex\Payments\Repositories\RefundRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * What Razorpay says about a refund, from its answer or its webhook. Processed
 * closes the refund and turns the order from refund_pending to refunded; it is
 * final, so a repeated or late event changes nothing. Failed is recorded and
 * logged, and the order keeps reading refund_pending for staff to follow up.
 */
class RecordRefundOutcomeAction
{
    public function __construct(
        private readonly RefundRepository $refunds,
        private readonly PaymentRepository $payments,
        private readonly MarkOrderRefundedAction $markOrderRefunded,
    ) {}

    public function handle(Refund $refund, GatewayRefund $outcome): void
    {
        DB::transaction(function () use ($refund, $outcome): void {
            $locked = $this->refunds->lockForUpdate($refund->id);

            if ($locked === null || $locked->status === RefundStatus::Processed) {
                return;
            }

            $status = RefundStatus::tryFrom($outcome->status) ?? RefundStatus::Pending;

            $this->refunds->update($locked, [
                'razorpay_refund_id' => $locked->razorpay_refund_id ?? ($outcome->id === '' ? null : $outcome->id),
                // The webhook can overtake the answer to our own call, which
                // then still says pending.
                'status' => $status === RefundStatus::Pending ? $locked->status : $status,
                'processed_at' => $status === RefundStatus::Processed ? Carbon::now() : null,
            ]);

            if ($status === RefundStatus::Failed) {
                Log::error('Razorpay could not complete a refund.', ['refund_id' => $locked->id, 'razorpay_refund_id' => $outcome->id]);
            }

            if ($status === RefundStatus::Processed) {
                $this->payments->update($locked->payment, ['status' => PaymentStatus::Refunded]);
                $this->markOrderRefunded->handle($locked->payment->order);
            }
        });
    }
}
