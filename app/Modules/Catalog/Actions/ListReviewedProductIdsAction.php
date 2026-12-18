<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ReviewRepository;

/**
 * The ids of every product the customer has reviewed, whatever its moderation
 * status - what the app's order screens mark as "Reviewed".
 */
class ListReviewedProductIdsAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    /**
     * @return array<int, int>
     */
    public function handle(int $userId): array
    {
        return $this->reviews->productIdsReviewedBy($userId);
    }
}
