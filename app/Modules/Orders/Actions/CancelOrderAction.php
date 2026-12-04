<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Dates;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Actions\ReleaseSlotAction;
use Florex\Offers\Actions\ReleaseCouponRedemptionAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Events\OrderCancelled;
use Florex\Orders\Exceptions\OrderNotCancellableException;
use Florex\Orders\Models\Order;
use Florex\Payments\Actions\IssueRefundAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Customer or admin cancellation. A customer may cancel only while the order is
 * awaiting confirmation or confirmed, and only before the cutoff; an admin is
 * not bound by the cutoff.
 */
class CancelOrderAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly IssueRefundAction $issueRefund,
        private readonly ReleaseSlotAction $releaseSlot,
        private readonly ReleaseCouponRedemptionAction $releaseCoupon,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @throws OrderNotCancellableException
     */
    public function handle(Order $order, ?int $cancelledBy = null, ?string $reason = null, bool $byAdmin = false): Order
    {
        if (! in_array($order->status, OrderStatus::cancellableStatuses(), true)) {
            throw OrderNotCancellableException::becauseOfStatus();
        }

        if (! $byAdmin) {
            $this->assertWithinCutoff($order);
        }

        return DB::transaction(function () use ($order, $cancelledBy, $reason, $byAdmin): Order {
            $refund = $this->issueRefund->handle($order->id, $reason ?? 'Order cancelled.');

            $this->releaseSlot->handle($order->delivery_date->toImmutable(), $order->delivery_slot_id);
            $this->releaseCoupon->handle($order->id);

            $order = $this->transition->handle(
                $order,
                OrderStatus::Cancelled,
                $reason ?? 'Order cancelled.',
                $cancelledBy,
                [
                    'cancelled_at' => Carbon::now(),
                    'payment_status' => $refund !== null ? PaymentStatus::Refunded : $order->payment_status,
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
