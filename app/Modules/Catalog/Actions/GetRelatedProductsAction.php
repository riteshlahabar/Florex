<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\ProductRepository;
use Illuminate\Database\Eloquent\Collection;

class GetRelatedProductsAction
{
    public function __construct(private readonly ProductRepository $products) {}

    /**
     * @return Collection<int, Product>
     */
    public function handle(Product $product, int $limit = 4): Collection
    {
        return $this->products->relatedFor($product, $limit);
    }
}
