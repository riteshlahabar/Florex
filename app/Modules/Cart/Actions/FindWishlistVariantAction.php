<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Catalog\Actions\GetDisplayVariantAction;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Which option of a saved product goes to the cart: the one whose price the
 * wishlist shows. Null when it cannot be bought now.
 */
class FindWishlistVariantAction
{
    public function __construct(private readonly GetDisplayVariantAction $displayVariant) {}

    public function handle(?Product $product): ?ProductVariant
    {
        if ($product === null || ! $product->isOnSale()) {
            return null;
        }

        $variant = $this->displayVariant->handle($product);

        return $variant?->isInStock() ? $variant : null;
    }
}
