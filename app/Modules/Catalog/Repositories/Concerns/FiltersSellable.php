<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Concerns;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one definition of "sellable": an active variant of a product on sale -
 * switched on, not archived and inside its sale schedule.
 *
 * It is shared rather than re-written per query so the shop listing, the
 * product page, the API and the cart can never disagree about whether something
 * can be bought - a mismatch there shows a customer a product they cannot add.
 */
trait FiltersSellable
{
    /**
     * Constrain a product query to the products on sale now. The SQL twin of
     * `Product::isOnSale()`; change both together.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    protected function whereOnSale(Builder $query): Builder
    {
        $now = now();

        return $query
            ->where('products.is_active', true)
            ->whereNull('products.archived_at')
            ->where(fn (Builder $from) => $from
                ->whereNull('products.available_from')
                ->orWhere('products.available_from', '<=', $now))
            ->where(fn (Builder $until) => $until
                ->whereNull('products.available_until')
                ->orWhere('products.available_until', '>', $now));
    }

    /**
     * Constrain a product query to products with at least one sellable variant.
     *
     * @param  Builder<Product>  $query
     */
    protected function whereHasSellableVariant(Builder $query): void
    {
        $query->whereHas('variants', fn (Builder $variants) => $variants->where('is_active', true));
    }

    /**
     * Constrain a product query to products a customer can buy now: an active
     * variant with stock that no other order is holding. The SQL twin of the
     * `is_in_stock` flag on a product; mirrors `ProductVariant::isInStock()`,
     * so change both together.
     *
     * @param  Builder<Product>  $query
     */
    protected function whereHasVariantInStock(Builder $query): void
    {
        $query->whereHas('variants', fn (Builder $variants) => $variants
            ->where('is_active', true)
            ->whereRaw('stock >= reserved_stock + min_quantity'));
    }

    /**
     * Constrain a variant query to the sellable ones.
     *
     * @param  Builder<ProductVariant>  $query
     * @return Builder<ProductVariant>
     */
    protected function sellableVariants(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $product) => $this->whereOnSale($product));
    }

    /**
     * Sub-select of the lowest sellable variant price for the outer product row.
     *
     * Price sorting and price filtering both need this in SQL rather than PHP,
     * otherwise paginating a price-sorted shop page returns the wrong rows.
     */
    protected function minSellablePriceSubquery(): QueryBuilder
    {
        return ProductVariant::query()
            ->selectRaw('MIN(price_paise)')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('is_active', true)
            ->toBase();
    }
}
