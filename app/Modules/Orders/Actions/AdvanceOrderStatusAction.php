<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;
use Florex\Orders\Exceptions\IllegalStatusTransitionException;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Support\Facades\DB;

/**
 * Admin fulfilment moves that need only a click, from processing to completed.
 * OrderStatus::canAdvanceTo() decides: assigning, delivered, a failed delivery and
 * trying one again have their own Actions, which take what each of them needs.
 */
class AdvanceOrderStatusAction
{
    public function __construct(
        private readonly TransitionOrderStatusAction $transition,
        private readonly OrderRepository $orders,
    ) {}

    /**
     * @throws IllegalStatusTransitionException
     */
    public function handle(Order $order, OrderStatus $to, int $adminId, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $adminId, $note): Order {
            // Two admins may click at once: the second decides on the new status.
            $order = $this->orders->lockFresh($order);
            $from = $order->status;

            if (! $from->canAdvanceTo($to)) {
                throw IllegalStatusTransitionException::between($from, $to);
            }

            $order = $this->transition->handle($order, $to, $note, $adminId, [], OrderActorType::Admin);

            event(new OrderStatusAdvanced($order, $from, $to));

            return $order;
        });
    }
}
