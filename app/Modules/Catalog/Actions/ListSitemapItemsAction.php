<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ProductRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * The categories and products that have a public page, for the sitemap. Slug and
 * last change only.
 */
class ListSitemapItemsAction
{
    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly ProductRepository $products,
    ) {}

    /**
     * @return array{categories: Collection<int, Category>, products: Collection<int, Product>}
     */
    public function handle(): array
    {
        return [
            'categories' => $this->categories->forSitemap(),
            'products' => $this->products->forSitemap(),
        ];
    }
}
