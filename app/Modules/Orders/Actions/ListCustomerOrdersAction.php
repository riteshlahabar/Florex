<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Models\Order;
use Florex\Orders\Repositories\OrderRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListCustomerOrdersAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return LengthAwarePaginator<int, Order>
     */
    public function handle(int $userId, int $perPage = 10): LengthAwarePaginator
    {
        return $this->orders->paginateForUser($userId, $perPage);
    }
}
