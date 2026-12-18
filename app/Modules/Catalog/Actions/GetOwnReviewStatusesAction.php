<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\ReviewStatus;
use Florex\Catalog\Repositories\ReviewRepository;

/**
 * Which of these products has the customer already reviewed, and where does
 * each review stand in moderation?
 *
 * Read by the product page (form, or "you reviewed this") and the order
 * details page ("Write a review" or "Reviewed" per item). Scoped to the
 * author, so it never reveals anyone else's pending review.
 */
class GetOwnReviewStatusesAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    /**
     * @param  array<int, int>  $productIds
     * @return array<int, ReviewStatus> product id => status
     */
    public function handle(int $userId, array $productIds): array
    {
        return $this->reviews->statusesByAuthor($userId, array_values(array_unique($productIds)));
    }
}
