<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\DeliveryFailureReason;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\DeliveryRecordRepository;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * An attempt that did not end in a delivery. The reason and remarks are for
 * staff; the customer's timeline shows only the step. The order keeps its slot
 * place until it is rescheduled or cancelled.
 */
class RecordFailedDeliveryAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DeliveryRecordRepository $records,
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    /**
     * @throws IllegalStatusTransitionException
     */
    public function handle(Order $order, DeliveryFailureReason $reason, ?string $remarks, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $reason, $remarks, $adminId): Order {
            $order = $this->orders->lockFresh($order);
            $from = $order->status;

            $order = $this->transition->handle($order, OrderStatus::DeliveryFailed, null, $adminId, [], OrderActorType::Admin);
            $this->records->recordFailed($order, $reason, $remarks, Carbon::now(), $adminId);

            event(new OrderStatusAdvanced($order, $from, OrderStatus::DeliveryFailed));

            return $order;
        });
    }
}
