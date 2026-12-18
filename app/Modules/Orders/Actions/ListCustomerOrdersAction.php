<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Enums\OrderListStatus;
use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\CustomerOrderListRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The caller's orders, newest first. `$status` narrows to active or past
 * orders and `$orderNumberSearch` to order numbers containing the term; both
 * are optional and combine.
 */
class ListCustomerOrdersAction
{
    public function __construct(private readonly CustomerOrderListRepository $orders) {}

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(
        int $userId,
        int $perPage = 10,
        ?OrderListStatus $status = null,
        ?string $orderNumberSearch = null,
    ): LengthAwarePaginator {
        return $this->orders->paginateForUser($userId, $perPage, $status, $orderNumberSearch);
    }
}
