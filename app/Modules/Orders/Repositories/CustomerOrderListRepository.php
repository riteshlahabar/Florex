<?php

declare(strict_types=1);

namespace Florex\Orders\Repositories;

use App\Support\Database\LikeSearch;
use Florex\Orders\Enums\OrderListStatus;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The customer's own order list (web account pages and `GET /api/v1/orders`).
 *
 * Always scoped to the caller's user id first; the filters only narrow it.
 * Everything a list card shows is eager-loaded, so the query count does not
 * grow with the number of orders on the page.
 */
class CustomerOrderListRepository
{
    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginateForUser(
        int $userId,
        int $perPage = 10,
        ?OrderListStatus $status = null,
        ?string $orderNumberSearch = null,
    ): LengthAwarePaginator {
        return Order::query()
            ->with([
                'items.variant.product.images',
                'slot',
                // Oldest first, the same order as the tracking timeline.
                'statusHistory' => fn ($history) => $history->orderBy('created_at')->orderBy('id'),
            ])
            ->where('user_id', $userId)
            ->when($status !== null, fn (Builder $query) => $this->whereListStatus($query, $status))
            ->when(
                $orderNumberSearch !== null,
                fn (Builder $query) => LikeSearch::where($query, 'order_number', (string) $orderNumberSearch),
            )
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  Builder<Order>  $query
     */
    private function whereListStatus(Builder $query, OrderListStatus $status): void
    {
        match ($status) {
            OrderListStatus::Active => $query->whereIn('status', OrderStatus::activeValues()),
            OrderListStatus::Past => $query->whereNotIn('status', OrderStatus::activeValues()),
        };
    }
}
