<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\CustomerCancellationRule;
use Florex\Payments\Actions\IssueRefundAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Customer or admin cancellation. A customer may cancel directly only before
 * processing starts (awaiting confirmation or confirmed) and before the cutoff;
 * after that they request cancellation and an admin decides. An admin may
 * cancel until the order leaves the shop, or after a failed delivery, and is not
 * bound by the cutoff.
 */
class CancelOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly IssueRefundAction $issueRefund,
        private readonly ReleaseOrderHoldsAction $releaseHolds,
        private readonly CustomerCancellationRule $customerRule,
    ) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function handle(Order $order, ?int $cancelledBy = null, ?string $reason = null, bool $byAdmin = false): Order
    {
        // A customer's cancellation follows the shared rule (status, unpaid
        // online order, cutoff) that `is_cancellable` and the web button use.
        if ($byAdmin) {
            if (! in_array($order->status, OrderStatus::adminCancellableStatuses(), true)) {
                throw OrderNotCancellableException::becauseOfStatus();
            }
        } else {
            $this->customerRule->assert($order);
        }

        $cancelled = DB::transaction(function () use ($order, $cancelledBy, $reason, $byAdmin): Order {
            $refund = $this->issueRefund->handle($order->id, $reason ?? 'Order cancelled.');

            $this->releaseHolds->handle($order, $order->status);

            $order = $this->transition->handle(
                $order,
                OrderStatus::Cancelled,
                $reason ?? 'Order cancelled.',
                $cancelledBy,
                [
                    'cancelled_at' => Carbon::now(),
                    // A pending customer request is answered by this cancellation.
                    'cancellation_requested_at' => null,
                    'payment_status' => $refund !== null ? PaymentStatus::RefundPending : $order->payment_status,
                ],
                // The one transition either side can make, so the actor type
                // follows who actually made it.
                $byAdmin ? OrderActorType::Admin : OrderActorType::Customer,
            );

            event(new OrderCancelled($order, $reason));

            return $order;
        });

        // The refund goes out after the commit and may be completed by now: a
        // test payment's is, when the queue runs at once.
        return $cancelled->refresh();
    }
}
