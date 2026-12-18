<?php

declare(strict_types=1);

namespace Florex\Catalog\Repositories\Concerns;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one definition of "sellable": an active variant of an active product.
 *
 * It is shared rather than re-written per query so the shop listing, the
 * product page, the API and the cart can never disagree about whether something
 * can be bought - a mismatch there shows a customer a product they cannot add.
 */
trait FiltersSellable
{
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
            ->whereColumn('stock', '>', 'reserved_stock'));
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
            ->whereHas('product', fn (Builder $product) => $product->where('is_active', true));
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
