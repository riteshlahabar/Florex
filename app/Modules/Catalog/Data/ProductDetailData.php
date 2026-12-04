<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Everything the product page renders, assembled once so the storefront and the
 * API never each build a different half of it.
 */
final readonly class ProductDetailData
{
    /**
     * @param  Collection<int, Product>  $related
     * @param  LengthAwarePaginator<int, Model>  $reviews
     * @param  array<int, int>  $ratingBreakdown  approved counts per star, 1..5
     */
    public function __construct(
        public Product $product,
        public Collection $related,
        public LengthAwarePaginator $reviews,
        public array $ratingBreakdown,
    ) {}

    /**
     * Total approved reviews, derived from the breakdown so it cannot disagree
     * with the bars shown next to it.
     */
    public function approvedReviewCount(): int
    {
        return array_sum($this->ratingBreakdown);
    }
}
