<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Cart\Repositories\WishlistRepository;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Repositories\OrderRepository;

/**
 * The "at a glance" counts on the account dashboard. Every count is scoped to
 * the user id the caller passes, which comes from the session.
 */
class BuildAccountOverviewAction
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly WishlistRepository $wishlist,
    ) {}

    /**
     * @return array{orders: int, in_progress: int, wishlist: int}
     */
    public function handle(int $userId): array
    {
        return [
            'orders' => $this->orders->countForUser($userId),
            'in_progress' => $this->orders->countForUser($userId, OrderStatus::inProgressStatuses()),
            'wishlist' => $this->wishlist->countForUser($userId),
        ];
    }
}
