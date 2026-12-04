<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Wishlist;
use Florex\Cart\Repositories\WishlistRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListWishlistAction
{
    public function __construct(private readonly WishlistRepository $wishlists) {}

    /**
     * @return LengthAwarePaginator<int, Wishlist>
     */
    public function handle(int $userId, int $perPage = 12): LengthAwarePaginator
    {
        return $this->wishlists->paginateForUser($userId, $perPage);
    }
}
