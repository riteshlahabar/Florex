<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A moderator publishes a review.
 *
 * This is the only way a review becomes visible. Submission deliberately lands
 * everything as `pending`, so without this Action a review could never appear
 * at all - and the product's public rating moves here and nowhere else.
 *
 * Idempotent: approving an already-approved review changes nothing and does not
 * double-count it in the average.
 */
class ApproveReviewAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    public function handle(Review $review, int $adminId): Review
    {
        if ($review->status === ReviewStatus::Approved) {
            return $review;
        }

        return DB::transaction(function () use ($review, $adminId): Review {
            $approved = $this->reviews->applyModeration($review, [
                'status' => ReviewStatus::Approved,
                'approved_at' => Carbon::now(),
                'approved_by' => $adminId,
            ]);

            // The denormalised rating on the product is recomputed from
            // approved rows only, in the same transaction - a published review
            // and the average it is part of must never disagree.
            $this->reviews->recalculateProductRating($approved->product);

            return $approved;
        });
    }
}
