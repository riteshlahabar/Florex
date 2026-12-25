<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Dates;
use Florex\Delivery\Actions\ListAssignableStaffAction;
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
 * Tries a failed delivery again in the same date and slot. The order never gave
 * its slot place up, so the slot counter is not touched. It stays with the same
 * person if they can still take it; otherwise it waits at packed for another.
 *
 * Once the delivery day is over, only RescheduleDeliveryAction can help.
 */
class RetryDeliveryAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DeliveryRecordRepository $records,
        private readonly ListAssignableStaffAction $assignable,
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    /**
     * @throws DeliveryRefusedException
     * @throws IllegalStatusTransitionException
     */
    public function handle(Order $order, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $adminId): Order {
            $order = $this->orders->lockFresh($order);

            // Packed can also be reached from other steps, so say it here.
            if ($order->status !== OrderStatus::DeliveryFailed) {
                throw IllegalStatusTransitionException::between($order->status, OrderStatus::DeliveryAssigned);
            }

            if ($order->delivery_date->format('Y-m-d') < Dates::today()->format('Y-m-d')) {
                throw DeliveryRefusedException::dayHasPassed((string) Dates::date($order->delivery_date));
            }

            $keepsPerson = $order->delivery_staff_id !== null
                && $this->assignable->handle()->contains('id', $order->delivery_staff_id);

            if (! $keepsPerson && $order->delivery_staff_id !== null) {
                $this->records->recordAssignment($order, $order->delivery_staff_id, null, $adminId);
            }

            $to = $keepsPerson ? OrderStatus::DeliveryAssigned : OrderStatus::Packed;
            $order = $this->transition->handle(
                $order,
                $to,
                'We will try the delivery again.',
                $adminId,
                $keepsPerson ? [] : ['delivery_staff_id' => null],
                OrderActorType::Admin,
            );

            event(new OrderStatusAdvanced($order, OrderStatus::DeliveryFailed, $to));

            return $order;
        });
    }
}
