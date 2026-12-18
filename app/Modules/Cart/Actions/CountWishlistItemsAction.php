<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Repositories\WishlistRepository;

/**
 * How many products a customer has on their wishlist.
 */
class CountWishlistItemsAction
{
    public function __construct(private readonly WishlistRepository $wishlist) {}

    public function handle(int $userId): int
    {
        return $this->wishlist->countForUser($userId);
    }
}
