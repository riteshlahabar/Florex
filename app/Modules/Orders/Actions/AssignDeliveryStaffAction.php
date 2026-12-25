<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Delivery\Actions\GetAssignableStaffAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\DeliveryRefusedException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\DeliveryRecordRepository;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives an order to a delivery person, or to another one. A packed order becomes
 * delivery assigned; one already assigned or out for delivery keeps its status.
 * Every change of person is recorded for staff, never on the customer's timeline.
 */
class AssignDeliveryStaffAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DeliveryRecordRepository $records,
        private readonly GetAssignableStaffAction $assignable,
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    /**
     * @throws DeliveryRefusedException
     * @throws ValidationException when the person is switched off or unavailable
     */
    public function handle(Order $order, int $staffId, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $staffId, $adminId): Order {
            $order = $this->orders->lockFresh($order);

            if (! $order->status->isAssignable()) {
                throw DeliveryRefusedException::notAssignable($order->status);
            }

            $person = $this->assignable->handle($staffId);

            // The same person again is not a change.
            if ($order->delivery_staff_id !== $person->id) {
                $this->records->recordAssignment($order, $order->delivery_staff_id, $person->id, $adminId);
                $this->orders->update($order, ['delivery_staff_id' => $person->id]);
            }

            if ($order->status !== OrderStatus::Packed) {
                return $order->refresh();
            }

            $order = $this->transition->handle($order, OrderStatus::DeliveryAssigned, null, $adminId, [], OrderActorType::Admin);

            event(new OrderStatusAdvanced($order, OrderStatus::Packed, OrderStatus::DeliveryAssigned));

            return $order;
        });
    }
}
