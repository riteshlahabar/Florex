<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderPersonalDataRepository;

/**
 * Does the customer have an open order, or money FLOREX still has to give back?
 * An account cannot be deleted while they do.
 */
class HasUnfinishedOrdersAction
{
    public function __construct(private readonly OrderPersonalDataRepository $orders) {}

    public function handle(int $userId): bool
    {
        return $this->orders->hasUnfinished($userId);
    }
}
