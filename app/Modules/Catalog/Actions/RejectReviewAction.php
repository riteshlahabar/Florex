<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Illuminate\Support\Facades\DB;

/**
 * A moderator turns a review down - abuse, a competitor, or a complaint that
 * belongs in the contact form rather than on a product page.
 *
 * The row is kept rather than deleted: the unique index on
 * (product_id, user_id) is what stops one customer reviewing the same product
 * twice, and deleting a rejected review would hand them an unlimited retry.
 *
 * Rejecting an approved review also recalculates the product's rating, because
 * taking a review down has to remove its effect on the average.
 */
class RejectReviewAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    public function handle(Review $review, int $adminId): Review
    {
        if ($review->status === ReviewStatus::Rejected) {
            return $review;
        }

        return DB::transaction(function () use ($review): Review {
            $rejected = $this->reviews->applyModeration($review, [
                'status' => ReviewStatus::Rejected,
                // Cleared: these record when it was published and by whom, and
                // it is no longer published.
                'approved_at' => null,
                'approved_by' => null,
            ]);

            $this->reviews->recalculateProductRating($rejected->product);

            return $rejected;
        });
    }
}
