<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\ProductPickerRepository;

/**
 * The products with these ids, in the order given, for an admin picker in
 * another module; an id with no product is dropped.
 */
class FindPickerProductsAction
{
    public function __construct(private readonly ProductPickerRepository $products) {}

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Product>
     */
    public function handle(array $ids): array
    {
        return $this->products->findInOrder($ids);
    }
}
