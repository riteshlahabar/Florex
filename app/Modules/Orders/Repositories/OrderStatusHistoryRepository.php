<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Collection;

class OrderStatusHistoryRepository
{
    public function record(
        Order $order,
        ?OrderStatus $from,
        OrderStatus $to,
        ?string $note = null,
        ?int $changedBy = null,
    ): OrderStatusHistory {
        return $order->statusHistory()->create([
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $changedBy,
        ]);
    }

    /**
     * The customer tracking timeline, oldest first.
     *
     * @return Collection<int, OrderStatusHistory>
     */
    public function timeline(Order $order): Collection
    {
        return $order->statusHistory()
            ->with('changedBy')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }
}
