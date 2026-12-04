<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cart and Orders reach the catalogue through here rather than querying
 * product tables themselves.
 */
class ProductVariantRepository
{
    /**
     * An active variant of an active product, with its product loaded.
     */
    public function findSellable(int $variantId): ?ProductVariant
    {
        return ProductVariant::query()
            ->with('product')
            ->whereKey($variantId)
            ->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->first();
    }

    /**
     * Sellable variants for a set of ids, keyed by id.
     *
     * @param  array<int, int>  $variantIds
     * @return Collection<int, ProductVariant>
     */
    public function findSellableMany(array $variantIds): Collection
    {
        return ProductVariant::query()
            ->with('product')
            ->whereKey($variantIds)
            ->where('is_active', true)
            ->whereHas('product', fn ($query) => $query->where('is_active', true))
            ->get()
            ->keyBy('id');
    }
}
