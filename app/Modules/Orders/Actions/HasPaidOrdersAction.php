<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderPersonalDataRepository;

/**
 * Has the customer ever paid for an order? If so there are tax records.
 */
class HasPaidOrdersAction
{
    public function __construct(private readonly OrderPersonalDataRepository $orders) {}

    public function handle(int $userId): bool
    {
        return $this->orders->hasPaid($userId);
    }
}
