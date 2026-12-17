<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Dates;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Payments\Actions\IssueRefundAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Customer or admin cancellation. A customer may cancel directly only before
 * processing starts (awaiting confirmation or confirmed) and before the cutoff;
 * after that they request cancellation and an admin decides. An admin may
 * cancel up to packing, and is not bound by the cutoff.
 */
class CancelOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly IssueRefundAction $issueRefund,
        private readonly ReleaseOrderHoldsAction $releaseHolds,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function handle(Order $order, ?int $cancelledBy = null, ?string $reason = null, bool $byAdmin = false): Order
    {
        $allowed = $byAdmin ? OrderStatus::adminCancellableStatuses() : OrderStatus::cancellableStatuses();

        // An unpaid online order is not the customer's to cancel: a payment may
        // still land, and leaving it simply lets it expire.
        if (! in_array($order->status, $allowed, true) || (! $byAdmin && OrderAwaitsPayment::check($order))) {
            throw OrderNotCancellableException::becauseOfStatus();
        }

        if (! $byAdmin) {
            $this->assertWithinCutoff($order);
        }

        return DB::transaction(function () use ($order, $cancelledBy, $reason, $byAdmin): Order {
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
    }

    /**
     * @throws OrderNotCancellableException
     */
    private function assertWithinCutoff(Order $order): void
    {
        $cutoffHours = $this->settings->integer('orders.cancellation_cutoff_hours', 24);
        $deadline = Dates::ist($order->delivery_date)?->startOfDay()->subHours($cutoffHours);
        $now = Dates::ist(Carbon::now());

        if ($deadline !== null && $now !== null && $now->greaterThan($deadline)) {
            throw OrderNotCancellableException::pastCutoff($cutoffHours);
        }
    }
}
