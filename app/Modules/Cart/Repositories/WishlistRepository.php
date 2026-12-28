<?php

declare(strict_types=1);

namespace Florex\Cart\Repositories;

use Florex\Cart\Models\Wishlist;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class WishlistRepository
{
    public function create(int $userId, int $productId): Wishlist
    {
        return Wishlist::query()->firstOrCreate([
            'user_id' => $userId,
            'product_id' => $productId,
        ]);
    }

    public function remove(int $userId, int $productId): void
    {
        Wishlist::query()
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->delete();
    }

    public function contains(int $userId, int $productId): bool
    {
        return Wishlist::query()->where('user_id', $userId)->where('product_id', $productId)->exists();
    }

    /**
     * One saved product of this customer, with what is needed to buy it.
     */
    public function findOrFail(int $userId, int $productId): Wishlist
    {
        return Wishlist::query()
            ->with('product.variants')
            ->where('user_id', $userId)
            ->where('product_id', $productId)
            ->firstOrFail();
    }

    public function countForUser(int $userId): int
    {
        return Wishlist::query()->where('user_id', $userId)->count();
    }

    /**
     * @return LengthAwarePaginator<int, Wishlist>
     */
    public function paginateForUser(int $userId, int $perPage = 12): LengthAwarePaginator
    {
        return Wishlist::query()
            ->with(['product.images', 'product.variants'])
            ->where('user_id', $userId)
            ->latest('id')
            ->paginate($perPage);
    }

    public function deleteAllForUser(int $userId): void
    {
        Wishlist::query()->where('user_id', $userId)->delete();
    }
}
