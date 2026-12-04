<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Adding the same variant again increments the quantity rather than creating a
 * second row. The unit price is snapshotted from the variant as it is now.
 */
class AddToCartAction
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductVariantRepository $variants,
    ) {}

    /**
     * @throws VariantUnavailableException
     */
    public function handle(Cart $cart, int $variantId, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);
        $variant = $this->variants->findSellable($variantId);

        if ($variant === null) {
            throw VariantUnavailableException::forVariant($variantId);
        }

        $existing = $this->carts->findItem($cart, $variantId);

        if ($existing instanceof CartItem) {
            $this->carts->setItemQuantity($existing, $existing->quantity + $quantity);

            return $existing->refresh();
        }

        return $this->carts->addItem($cart, $variantId, $quantity, $variant->price_paise);
    }
}
