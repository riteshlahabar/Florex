<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderRepository;

/**
 * How many orders are waiting on an admin's decision (rule 5). Read by the
 * admin dashboard and the sidebar badge.
 */
class CountAwaitingConfirmationAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function handle(): int
    {
        return $this->orders->awaitingConfirmationCount();
    }
}
