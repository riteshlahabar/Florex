<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Dates;
use App\Support\Exceptions\DomainRuleException;
use Carbon\CarbonImmutable;
use Florex\Catalog\Actions\GetDeliveryLimitsAction;
use Florex\Delivery\Actions\MoveSlotBookingAction;
use Florex\Delivery\Actions\ValidateDeliveryScheduleAction;
use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderRescheduled;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\DeliveryRecordRepository;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Support\OrderQuantities;
use Illuminate\Support\Facades\DB;

/**
 * Moves a failed delivery to another date and slot. The new ones pass the same
 * checks as a new order - PIN code, every date and slot rule, the products' own
 * rules, capacity - and the slot place moves in the same transaction, so a full
 * slot leaves the order exactly as it was.
 *
 * The order returns to packed with nobody assigned: the person was planned for
 * the old day. Stock and the amount paid do not change.
 */
class RescheduleDeliveryAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly DeliveryRecordRepository $records,
        private readonly ValidateDeliveryScheduleAction $validateSchedule,
        private readonly GetDeliveryLimitsAction $deliveryLimits,
        private readonly MoveSlotBookingAction $moveBooking,
        private readonly TransitionOrderStatusAction $transition,
    ) {}

    /**
     * @throws DomainRuleException when the order, date, PIN code or slot refuses it
     */
    public function handle(Order $order, CarbonImmutable $date, int $slotId, int $adminId): Order
    {
        return DB::transaction(function () use ($order, $date, $slotId, $adminId): Order {
            // The order's row first, then the slot counters, as every Action does.
            $order = $this->orders->lockFresh($order);

            if ($order->status !== OrderStatus::DeliveryFailed) {
                throw IllegalStatusTransitionException::between($order->status, OrderStatus::Packed);
            }

            $schedule = $this->validateSchedule->handle(
                $order->pincode,
                $date,
                $slotId,
                $this->deliveryLimits->forVariants(array_keys(OrderQuantities::for($order))),
            );

            $this->moveBooking->handle(
                $order->delivery_date->toImmutable(),
                $order->delivery_slot_id,
                $schedule->date,
                $schedule->slot,
            );

            if ($order->delivery_staff_id !== null) {
                $this->records->recordAssignment($order, $order->delivery_staff_id, null, $adminId);
            }

            $order = $this->transition->handle(
                $order,
                OrderStatus::Packed,
                // The customer reads this note.
                sprintf('Delivery rescheduled to %s, %s.', Dates::date($schedule->date), $schedule->slot->label),
                $adminId,
                [
                    'delivery_date' => $schedule->date->format('Y-m-d'),
                    'delivery_slot_id' => $schedule->slot->id,
                    'delivery_staff_id' => null,
                ],
                OrderActorType::Admin,
            );

            event(new OrderStatusAdvanced($order, OrderStatus::DeliveryFailed, OrderStatus::Packed));
            event(new OrderRescheduled($order));

            return $order;
        });
    }
}
