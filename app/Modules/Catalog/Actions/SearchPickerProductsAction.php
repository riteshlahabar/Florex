<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\ProductPickerRepository;
use Illuminate\Database\Eloquent\Collection;

/**
 * Products matching a typed name or SKU, optionally only in some categories,
 * for an admin picker in another module (the offer form). Other modules reach
 * the picker query through this Action, never the repository.
 */
class SearchPickerProductsAction
{
    public function __construct(private readonly ProductPickerRepository $products) {}

    /**
     * @param  array<int, int>  $categoryIds
     * @return Collection<int, Product>
     */
    public function handle(array $categoryIds, string $term, int $limit): Collection
    {
        return $this->products->search($categoryIds, $term, $limit);
    }
}
