<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\DisplayPrice;
use Florex\Catalog\Models\Product;

/**
 * The price a product shows, and its discount, taken from the variant
 * `GetDisplayVariantAction` picks. Price lives on the variant, so a product with
 * no active variant has no price to show and returns null - the caller renders
 * it as unavailable rather than as free.
 *
 * One implementation on purpose. The storefront card, the product page and the
 * API all showed the same number by coincidence of two separate
 * implementations agreeing, which is the state that rots quietly: the first time
 * one of them changes, two surfaces quote different prices for the same flower.
 */
class GetDisplayPriceAction
{
    public function __construct(private readonly GetDisplayVariantAction $displayVariant) {}

    public function handle(Product $product): ?DisplayPrice
    {
        $variant = $this->displayVariant->handle($product);

        return $variant === null ? null : DisplayPrice::forVariant($variant);
    }
}
