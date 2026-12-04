<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Approved reviews only - moderation status is enforced in the repository, so
 * no caller can accidentally publish a pending review.
 */
class ListApprovedReviewsAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    public function handle(Product $product, int $perPage = 10): LengthAwarePaginator
    {
        return $this->reviews->approvedFor($product, $perPage);
    }
}
