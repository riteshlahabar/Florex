<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\ProductVariant;

/**
 * Puts stock back when a confirmed order is cancelled before work on it
 * started - the flowers were deducted but never used.
 */
class RestockVariantAction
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
            $variant->stock = (int) $variant->stock + max(0, (int) ($quantities[$variant->getKey()] ?? 0));
            $variant->save();
        }
    }
}
