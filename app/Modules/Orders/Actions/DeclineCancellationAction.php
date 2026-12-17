<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderActorType;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Support\Facades\DB;

/**
 * An admin keeps the order going despite the customer's request. The request
 * is cleared and the reason recorded on the timeline the customer sees.
 */
class DeclineCancellationAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    public function handle(Order $order, int $adminId, string $reason): Order
    {
        if ($order->cancellation_requested_at === null) {
            return $order;
        }

        return DB::transaction(function () use ($order, $adminId, $reason): Order {
            $this->orders->update($order, ['cancellation_requested_at' => null]);
            $this->history->record($order, $order->status, $order->status, 'Cancellation request declined: '.$reason, $adminId, OrderActorType::Admin);

            return $order->refresh();
        });
    }
}
