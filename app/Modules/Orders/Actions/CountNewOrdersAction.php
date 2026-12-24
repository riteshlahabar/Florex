<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderRepository;

/**
 * How many paid orders are waiting for FLOREX to start on them (rule 5). Read
 * by the admin dashboard and the sidebar badge.
 */
class CountNewOrdersAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function handle(): int
    {
        return $this->orders->newPaidCount();
    }
}
