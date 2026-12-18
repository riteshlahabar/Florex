<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Florex\Orders\Repositories\OrderRepository;

/**
 * A customer's order counts for their account dashboard: every order, and
 * those on their way. Scoped to the user id the caller passes.
 */
class CountCustomerOrdersAction
{
    public function __construct(private readonly OrderRepository $orders) {}

    /**
     * @return array{total: int, in_progress: int}
     */
    public function handle(int $userId): array
    {
        return [
            'total' => $this->orders->countForUser($userId),
            'in_progress' => $this->orders->countInProgressForUser($userId),
        ];
    }
}
