<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Carbon\CarbonImmutable;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;

/**
 * Puts a product away: out of the shop and out of the admin's everyday list,
 * with its orders, reviews and stock history kept. Unlike a delete it is always
 * possible, and RestoreProductAction brings it back.
 */
class ArchiveProductAction
{
    public function __construct(private readonly ProductAdminRepository $products) {}

    public function handle(Product $product): void
    {
        if ($product->archived_at === null) {
            $this->products->setArchivedAt($product, CarbonImmutable::now());
        }
    }
}
