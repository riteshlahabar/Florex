<?php

declare(strict_types=1);

namespace Florex\Customers\Actions;

use Florex\Cart\Actions\CountWishlistItemsAction;
use Florex\Orders\Actions\CountCustomerOrdersAction;

/**
 * The "at a glance" counts on the account dashboard. Every count is scoped to
 * the user id the caller passes, which comes from the session.
 */
class BuildAccountOverviewAction
{
    public function __construct(
        private readonly CountCustomerOrdersAction $orders,
        private readonly CountWishlistItemsAction $wishlist,
    ) {}

    /**
     * @return array{orders: int, in_progress: int, wishlist: int}
     */
    public function handle(int $userId): array
    {
        $orders = $this->orders->handle($userId);

        return [
            'orders' => $orders['total'],
            'in_progress' => $orders['in_progress'],
            'wishlist' => $this->wishlist->handle($userId),
        ];
    }
}
