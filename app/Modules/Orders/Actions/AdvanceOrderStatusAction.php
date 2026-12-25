<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Admin fulfilment moves, from processing to completed or a failed delivery.
 * Only OrderStatus::fulfilmentStatuses() are reachable here, and the allow-list
 * in the status enum rejects any jump.
 */
class AdvanceOrderStatusAction
{
    public function __construct(private readonly TransitionOrderStatusAction $transition) {}

    /**
     * @throws IllegalStatusTransitionException
     */
    public function handle(Order $order, OrderStatus $to, int $adminId, ?string $note = null): Order
    {
        if (! in_array($to, OrderStatus::fulfilmentStatuses(), true)) {
            throw IllegalStatusTransitionException::between($order->status, $to);
        }

        return DB::transaction(function () use ($order, $to, $adminId, $note): Order {
            $from = $order->status;

            $order = $this->transition->handle(
                $order,
                $to,
                $note,
                $adminId,
                $to === OrderStatus::Delivered ? ['delivered_at' => Carbon::now()] : [],
                OrderActorType::Admin,
            );

            event(new OrderStatusAdvanced($order, $from, $to));

            return $order;
        });
    }
}
