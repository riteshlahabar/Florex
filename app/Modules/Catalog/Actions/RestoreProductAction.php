<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Illuminate\Support\Facades\DB;

/**
 * Brings an archived product back to the list, switched off: its price and
 * stock may be old, so staff look at it before the shop sells it again.
 */
class RestoreProductAction
{
    public function __construct(
        private readonly ProductAdminRepository $products,
        private readonly SaveProductAction $save,
    ) {}

    public function handle(Product $product): void
    {
        if ($product->archived_at === null) {
            return;
        }

        DB::transaction(function () use ($product): void {
            $this->products->setArchivedAt($product, null);
            $this->save->handle($product, ['is_active' => false]);
        });
    }
}
