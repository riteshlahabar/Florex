<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Exceptions\QuantityNotAllowedException;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Florex\Catalog\Support\QuantityRule;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Florex\Customers\Support\PriceAccess;

/**
 * Adding the same variant again increments the quantity rather than creating a
 * second row. The unit price is snapshotted from the variant as it is now.
 */
class AddToCartAction
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ProductVariantRepository $variants,
        private readonly PriceAccess $access,
    ) {}

    /**
     * @throws ApprovalRequiredException
     * @throws VariantUnavailableException
     * @throws QuantityNotAllowedException
     * @throws OutOfStockException
     */
    public function handle(Cart $cart, int $variantId, int $quantity = 1): CartItem
    {
        $this->access->assertCanBuy($cart->user_id);

        $quantity = max(1, $quantity);
        $variant = $this->variants->findSellable($variantId);

        if ($variant === null) {
            throw VariantUnavailableException::forVariant($variantId);
        }

        $existing = $this->carts->findItem($cart, $variantId);
        $inCart = $existing instanceof CartItem ? $existing->quantity : 0;
        $wanted = $quantity + $inCart;
        $available = $variant->isInStock() ? $variant->availableStock() : 0;

        if ($available > 0) {
            QuantityRule::of($variant)->assert($wanted, (string) $variant->product?->name, $inCart);
        }

        // Checked again, under lock, when the order is placed. This stops an
        // out-of-stock product being added at all.
        if ($wanted > $available) {
            throw OutOfStockException::for((string) $variant->product?->name, $available);
        }

        if ($existing instanceof CartItem) {
            $this->carts->setItemQuantity($existing, $wanted);

            return $existing->refresh();
        }

        return $this->carts->addItem($cart, $variantId, $quantity, $variant->price_paise);
    }
}
