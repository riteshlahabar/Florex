<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Data\DeliveryProof;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\DeliveryRefusedException;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\DeliveryRecordRepository;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

/**
 * The only way an order becomes delivered: with its proof. `delivered_at` is
 * when it was handed over, not when staff recorded it.
 */
class RecordDeliveryAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DeliveryRecordRepository $records,
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    /**
     * @throws IllegalStatusTransitionException
     * @throws DeliveryRefusedException
     */
    public function handle(Order $order, DeliveryProof $proof, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $proof, $adminId): Order {
            $order = $this->orders->lockFresh($order);
            $from = $order->status;

            // The typed time has no seconds, so it is compared by the minute.
            if ($order->placed_at !== null && $proof->deliveredAt->lt($order->placed_at->toImmutable()->startOfMinute())) {
                throw DeliveryRefusedException::deliveredBeforeOrdered();
            }

            $order = $this->transition->handle(
                $order,
                OrderStatus::Delivered,
                null,
                $adminId,
                ['delivered_at' => $proof->deliveredAt],
                OrderActorType::Admin,
            );
            $this->records->recordDelivered($order, $proof, $adminId);

            event(new OrderStatusAdvanced($order, $from, OrderStatus::Delivered));

            return $order;
        });
    }
}
