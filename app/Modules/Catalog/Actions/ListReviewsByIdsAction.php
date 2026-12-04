<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Review;
use Florex\Catalog\Repositories\ReviewRepository;
use Florex\Content\Actions\ResolveHomeSectionsAction;
use Illuminate\Database\Eloquent\Collection;

/**
 * Hand-picked approved reviews, in the order the ids were given - the
 * testimonials section's manual selection mode.
 *
 * @see ResolveHomeSectionsAction
 */
class ListReviewsByIdsAction
{
    public function __construct(private readonly ReviewRepository $reviews) {}

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Review>
     */
    public function handle(array $ids, int $limit = 6): Collection
    {
        return $this->reviews->byIds($ids, $limit);
    }
}
