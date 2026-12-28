<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories;

use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\Concerns\FiltersSellable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cart and Orders reach the catalogue through here rather than querying
 * product tables themselves.
 */
class ProductVariantRepository
{
    use FiltersSellable;

    /**
     * An active variant of a product on sale, with its product loaded.
     */
    public function findSellable(int $variantId): ?ProductVariant
    {
        return $this->sellableVariants(ProductVariant::query())
            ->with('product')
            ->whereKey($variantId)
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
        return $this->sellableVariants(ProductVariant::query())
            ->with('product')
            ->whereKey($variantIds)
            ->get()
            ->keyBy('id');
    }

    /**
     * Variants with their product, on sale or not - for the booking rules of
     * what is already in a cart or on an order.
     *
     * @param  array<int, int>  $variantIds
     * @return Collection<int, ProductVariant>
     */
    public function withProducts(array $variantIds): Collection
    {
        return ProductVariant::query()->with('product')->whereKey($variantIds)->get();
    }

    public function belongsToProduct(int $productId, int $variantId): bool
    {
        return ProductVariant::query()
            ->where('product_id', $productId)
            ->whereKey($variantId)
            ->exists();
    }

    /**
     * Whether any variant other than `$exceptVariantId` already uses the SKU.
     */
    public function skuTaken(string $sku, int $exceptVariantId): bool
    {
        return ProductVariant::query()
            ->where('sku', $sku)
            ->whereKeyNot($exceptVariantId)
            ->exists();
    }

    public function reservedStock(int $variantId): int
    {
        return (int) ProductVariant::query()->whereKey($variantId)->value('reserved_stock');
    }

    /**
     * A product's active variants, for when the caller did not eager-load them.
     *
     * @return Collection<int, ProductVariant>
     */
    public function activeForProduct(int $productId): Collection
    {
        return ProductVariant::query()
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Locks the given variants for update, in id order so two transactions
     * locking overlapping sets cannot deadlock. Call inside a transaction.
     *
     * @param  array<int, int>  $variantIds
     * @param  array<int, string>  $with  relations to eager-load
     * @return Collection<int, ProductVariant>
     */
    public function lockForUpdate(array $variantIds, array $with = []): Collection
    {
        return ProductVariant::query()
            ->with($with)
            ->whereKey($variantIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * Every variant of a product, locked in id order as above. Call inside a
     * transaction.
     *
     * @return Collection<int, ProductVariant>
     */
    public function lockForProduct(int $productId): Collection
    {
        return ProductVariant::query()
            ->where('product_id', $productId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * Clears the default flag on every other variant of the product, so a
     * product has at most one default variant.
     */
    public function clearOtherDefaults(int $productId, int $keepVariantId): void
    {
        ProductVariant::query()
            ->where('product_id', $productId)
            ->whereKeyNot($keepVariantId)
            ->update(['is_default' => false]);
    }
}
