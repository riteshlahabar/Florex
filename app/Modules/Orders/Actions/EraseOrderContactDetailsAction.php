<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderPersonalDataRepository;

/**
 * Takes names, numbers, addresses and the customer's own words off the orders
 * of an account being deleted. The orders themselves are kept.
 */
class EraseOrderContactDetailsAction
{
    public function __construct(private readonly OrderPersonalDataRepository $orders) {}

    public function handle(int $userId): void
    {
        $this->orders->eraseContactDetails($userId);
    }
}
