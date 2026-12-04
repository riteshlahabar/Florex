<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Florex\Orders\Repositories\OrderRepository;
use Florex\Orders\Repositories\OrderStatusHistoryRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The order plus its timeline, scoped to the owner. An order belonging to
 * someone else must look missing rather than forbidden - a 403 would confirm
 * the record exists.
 */
class GetOrderTrackingAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly OrderStatusHistoryRepository $history,
    ) {}

    /**
     * @return array{order: Order, timeline: Collection<int, OrderStatusHistory>}
     */
    public function handle(string $orderNumber, int $userId): array
    {
        $order = $this->orders->findByNumberForUser($orderNumber, $userId);

        if ($order === null) {
            throw (new ModelNotFoundException)->setModel(Order::class, [$orderNumber]);
        }

        return [
            'order' => $order,
            'timeline' => $this->history->timeline($order),
        ];
    }
}
