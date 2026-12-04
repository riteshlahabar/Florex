<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\DisplayPrice;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Which variant's price a product shows, and what the discount is.
 *
 * The rule: the **default** variant if there is an active one, otherwise the
 * **cheapest** active variant. Price lives on the variant, so a product with no
 * active variant has no price to show and returns null - the caller renders it
 * as unavailable rather than as free.
 *
 * One implementation on purpose. The storefront card, the product page and the
 * API all showed the same number by coincidence of two separate
 * implementations agreeing, which is the state that rots quietly: the first time
 * one of them changes, two surfaces quote different prices for the same flower.
 */
class GetDisplayPriceAction
{
    public function handle(Product $product): ?DisplayPrice
    {
        $variant = $this->displayVariant($product);

        return $variant === null ? null : DisplayPrice::forVariant($variant);
    }

    /**
     * Works off already-loaded variants when the caller eager-loaded them, so a
     * product grid does not issue a query per card.
     */
    public function displayVariant(Product $product): ?ProductVariant
    {
        $active = $product->relationLoaded('variants')
            ? $product->variants->where('is_active', true)
            : $product->variants()->where('is_active', true)->get();

        if ($active->isEmpty()) {
            return null;
        }

        $default = $active->firstWhere('is_default', true);

        if ($default instanceof ProductVariant) {
            return $default;
        }

        return $active->sortBy([
            fn (ProductVariant $a, ProductVariant $b): int => $a->price_paise->paise <=> $b->price_paise->paise,
            fn (ProductVariant $a, ProductVariant $b): int => $a->id <=> $b->id,
        ])->first();
    }
}
