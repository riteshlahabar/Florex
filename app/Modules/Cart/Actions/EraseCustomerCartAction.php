<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Repositories\CartRepository;
use Florex\Cart\Repositories\WishlistRepository;

/**
 * Deletes every cart and the wishlist of an account being deleted.
 */
class EraseCustomerCartAction
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly WishlistRepository $wishlist,
    ) {}

    public function handle(int $userId): void
    {
        $this->carts->deleteAllForUser($userId);
        $this->wishlist->deleteAllForUser($userId);
    }
}
