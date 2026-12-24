<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductRepository;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The one listing use case behind /shop, /category/{slug} and /search. Passing
 * a category limits the listing to that category's products.
 */
class ListProductsAction
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly PriceAccess $access,
    ) {}

    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function handle(ProductFilters $filters, ?Category $category = null): LengthAwarePaginator
    {
        if (! $this->access->visible()) {
            $filters = $filters->withoutPrices();
        }

        return $this->products->paginateFiltered($filters, $category?->id);
    }
}
