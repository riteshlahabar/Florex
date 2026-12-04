<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ProductRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The one listing use case behind /shop, /category/{slug} and /search. Passing
 * a category expands it to its descendants, so a parent category page shows the
 * children's products rather than looking empty.
 */
class ListProductsAction
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly CategoryRepository $categories,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(ProductFilters $filters, ?Category $category = null): LengthAwarePaginator
    {
        $categoryIds = $category instanceof Category
            ? $this->categories->descendantIds($category)
            : [];

        return $this->products->paginateFiltered($filters, $categoryIds);
    }
}
