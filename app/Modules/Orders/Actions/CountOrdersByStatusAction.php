<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderRepository;

/**
 * How many orders are in each status now, for the dashboard. Every order counts,
 * test orders too, so a figure matches the orders list it links to.
 */
class CountOrdersByStatusAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return array<string, int> status => orders; a status without orders is left out
     */
    public function handle(): array
    {
        return $this->orders->countByStatus();
    }
}
