<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\ProductVariant;

/**
 * Gives back the stock an unconfirmed order was holding (rejected, cancelled
 * before confirmation, or expired). Floored at zero, never below.
 */
class ReleaseVariantStockAction
{
    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     */
    public function handle(array $quantities): void
    {
        $variants = ProductVariant::query()
            ->whereKey(array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($variants as $variant) {
            $variant->reserved_stock = max(0, (int) $variant->reserved_stock - (int) ($quantities[$variant->getKey()] ?? 0));
            $variant->save();
        }
    }
}
