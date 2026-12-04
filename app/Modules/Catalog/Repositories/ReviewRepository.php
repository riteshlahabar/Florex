<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Only approved reviews ever leave this class. A pending or rejected review
 * must never reach the storefront or the API, so the status filter lives here
 * rather than in each caller.
 */
class ReviewRepository
{
    public function existsFor(int $productId, int $userId): bool
    {
        return Review::query()
            ->where('product_id', $productId)
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Writes a review including the server-decided columns - `is_verified` and
     * `status` - which are deliberately not mass assignable on the model, so
     * this has to bypass the guard.
     *
     * Only ever pass an explicit, server-built array here, never request data:
     * a client that could set `status` would publish its own review, and one
     * that could set `is_verified` would award itself the verified badge.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Review
    {
        $review = new Review;

        $review->forceFill($attributes)->save();

        return $review->refresh();
    }

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    public function approvedFor(Product $product, int $perPage = 10): LengthAwarePaginator
    {
        return Review::query()
            ->where('product_id', $product->id)
            ->where('status', ReviewStatus::Approved)
            ->with('user:id,name')
            ->latest('approved_at')
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Approved counts per star, 1 to 5, for the rating bars on the product
     * page. Stars with no reviews are returned as zero so the caller never has
     * to fill gaps.
     *
     * @return array<int, int>
     */
    public function ratingBreakdown(Product $product): array
    {
        $counts = Review::query()
            ->where('product_id', $product->id)
            ->where('status', ReviewStatus::Approved)
            ->groupBy('rating')
            ->selectRaw('rating, COUNT(*) as total')
            ->pluck('total', 'rating')
            ->all();

        $breakdown = [];

        for ($star = 1; $star <= 5; $star++) {
            $breakdown[$star] = (int) ($counts[$star] ?? 0);
        }

        return $breakdown;
    }

    /**
     * Hand-picked reviews, returned in the order the ids were given so an
     * admin's arrangement of a testimonials block is preserved. Still approved
     * only - naming an id cannot publish a pending review.
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, Review>
     */
    public function byIds(array $ids, int $limit = 6): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $found = Review::query()
            ->whereKey($ids)
            ->where('status', ReviewStatus::Approved)
            ->with(['user:id,name', 'product:id,name,slug'])
            ->take($limit)
            ->get()
            ->keyBy('id');

        $ordered = [];

        foreach ($ids as $id) {
            if ($found->has($id)) {
                $ordered[] = $found->get($id);
            }
        }

        return new Collection($ordered);
    }

    /**
     * The home testimonials section's "auto by rating" mode. A fresh install
     * has no approved reviews, so an empty collection here is expected rather
     * than a fault.
     *
     * @return Collection<int, Review>
     */
    public function topRated(int $limit = 6): Collection
    {
        return Review::query()
            ->where('status', ReviewStatus::Approved)
            ->with(['user:id,name', 'product:id,name,slug'])
            ->orderByDesc('rating')
            ->latest('approved_at')
            ->take($limit)
            ->get();
    }
}
