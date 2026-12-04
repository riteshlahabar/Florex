<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Wishlist;
use Florex\Cart\Repositories\WishlistRepository;

/**
 * User-scoped, authentication required. The unique (user, product) pair makes a
 * repeated add a no-op rather than a duplicate row.
 */
class AddToWishlistAction
{
    public function __construct(private readonly WishlistRepository $wishlists) {}

    public function handle(int $userId, int $productId): Wishlist
    {
        return $this->wishlists->create($userId, $productId);
    }
}
