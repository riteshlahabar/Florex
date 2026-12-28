<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Only approved reviews ever leave the public reads on this class. A pending or
 * rejected review must never reach the storefront or the API, so the status
 * filter lives here rather than in each caller.
 *
 * The moderation reads at the bottom are the deliberate exception: the admin
 * queue exists precisely to see what is NOT approved yet. They are named so it
 * is obvious which is which.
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
     * The customer's own reviews of the given products, any status - the one
     * read where a pending review is shown, and only ever to its author.
     *
     * @param  array<int, int>  $productIds
     * @return array<int, ReviewStatus> product id => status
     */
    public function statusesByAuthor(int $userId, array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return Review::query()
            ->where('user_id', $userId)
            ->whereIn('product_id', $productIds)
            ->get(['product_id', 'status'])
            ->mapWithKeys(fn (Review $review): array => [(int) $review->product_id => $review->status])
            ->all();
    }

    /**
     * Every product the customer has reviewed, any status. Small - one row per
     * product the customer ever reviewed - so it is read whole, once a request.
     *
     * @return array<int, int>
     */
    public function productIdsReviewedBy(int $userId): array
    {
        return Review::query()
            ->where('user_id', $userId)
            ->pluck('product_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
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

    public function findApproved(int $productId, int $reviewId): ?Review
    {
        return Review::query()
            ->where('product_id', $productId)
            ->where('status', ReviewStatus::Approved)
            ->find($reviewId);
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

    public function pendingCount(): int
    {
        return Review::query()->where('status', ReviewStatus::Pending)->count();
    }

    /**
     * Moderation writes. `status`, `approved_at` and `approved_by` are
     * deliberately NOT mass assignable - a client payload reaching them would
     * let a customer publish their own review - so this forceFills values the
     * Action has built, never request data.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function applyModeration(Review $review, array $attributes): Review
    {
        $review->forceFill($attributes)->save();

        return $review->refresh();
    }

    /**
     * The product's public rating, recomputed from APPROVED reviews only.
     *
     * `rating_avg` and `rating_count` are denormalised onto the product so a
     * listing of 12 cards does not aggregate reviews 12 times. They must move
     * only on moderation: a pending one-star review that dragged the shown
     * average would be publishing its effect before anyone approved it.
     *
     * @return array{avg: string, count: int}
     */
    public function recalculateProductRating(Product $product): array
    {
        // One aggregate query rather than a count() and an avg() off the same
        // builder - two aggregates on one instance is a trap worth not setting.
        $totals = Review::query()
            ->where('product_id', $product->id)
            ->where('status', ReviewStatus::Approved)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        $count = (int) ($totals->total ?? 0);
        $avg = $count === 0
            ? '0.00'
            : number_format((float) $totals->average, 2, '.', '');

        $product->forceFill(['rating_avg' => $avg, 'rating_count' => $count])->save();

        return ['avg' => $avg, 'count' => $count];
    }

    /** No rating changes: only published reviews count towards one. */
    public function deleteUnpublishedBy(int $userId): void
    {
        Review::query()->where('user_id', $userId)->where('status', '!=', ReviewStatus::Approved)->delete();
    }
}
