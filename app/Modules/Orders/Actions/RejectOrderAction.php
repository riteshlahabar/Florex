<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderRejected;
use Florex\Orders\Models\Order;
use Florex\Payments\Actions\IssueRefundAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rule 5. An admin refuses a paid order - stock or the date turned out to be
 * unavailable. A reason is required, because the customer is told it.
 *
 * The refund is requested inside this transaction, not in a follow-up job:
 * rejecting a paid order without refunding leaves the customer out of pocket.
 * Payment status reads refund_pending until the gateway reports the refund
 * processed - never refunded on the strength of the request alone.
 */
class RejectOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly IssueRefundAction $issueRefund,
        private readonly ReleaseOrderHoldsAction $releaseHolds,
    ) {}

    public function handle(Order $order, ?int $adminId, string $reason): Order
    {
        return DB::transaction(function () use ($order, $adminId, $reason): Order {
            $refund = $this->issueRefund->handle($order->id, $reason, $adminId);

            $this->releaseHolds->handle($order, $order->status);

            $order = $this->transition->handle(
                $order,
                OrderStatus::Rejected,
                $reason,
                $adminId,
                [
                    'rejected_at' => Carbon::now(),
                    'rejected_by' => $adminId,
                    'rejection_reason' => $reason,
                    'payment_status' => $refund !== null ? PaymentStatus::RefundPending : $order->payment_status,
                ],
                $adminId !== null ? OrderActorType::Admin : OrderActorType::System,
            );

            event(new OrderRejected($order, $reason));

            return $order;
        });
    }
}
