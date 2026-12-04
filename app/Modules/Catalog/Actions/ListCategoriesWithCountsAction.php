<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Active categories with a `products_count` for the shop sidebar.
 *
 * The count respects the sellable predicate - an active product with at least
 * one active variant - so the sidebar never advertises a category whose only
 * products cannot be bought. A customer clicking "Roses (3)" and finding one
 * product is worse than no count at all.
 *
 * Separate from ListCategoriesAction because that one serves the nav and the
 * home grid from a cached tree, while this carries counts that change whenever
 * a product or variant is toggled and so is read live.
 */
class ListCategoriesWithCountsAction
{
    public function __construct(private readonly CategoryRepository $categories) {}

    /**
     * @return Collection<int, Category>
     */
    public function handle(): Collection
    {
        return $this->categories->activeWithProductCounts();
    }
}
