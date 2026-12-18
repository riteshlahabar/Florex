<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Which variant a product quotes: the **default** variant if there is an active
 * one, otherwise the **cheapest** active variant (lowest id on a tie). Null when
 * the product has no active variant.
 *
 * Works off already-loaded variants when the caller eager-loaded them, so a
 * product grid does not issue a query per card; otherwise the active variants
 * come from the repository.
 */
class GetDisplayVariantAction
{
    public function __construct(private readonly ProductVariantRepository $variants) {}

    public function handle(Product $product): ?ProductVariant
    {
        $active = $product->relationLoaded('variants')
            ? $product->variants->where('is_active', true)
            : $this->variants->activeForProduct($product->id);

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
