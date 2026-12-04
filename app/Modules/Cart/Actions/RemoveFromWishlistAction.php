<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Repositories\WishlistRepository;

class RemoveFromWishlistAction
{
    public function __construct(private readonly WishlistRepository $wishlists) {}

    public function handle(int $userId, int $productId): void
    {
        $this->wishlists->remove($userId, $productId);
    }
}
