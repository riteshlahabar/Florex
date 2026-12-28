<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Support\QuantityRule;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Quantity change, to one the variant is sold in (QuantityRule). The item must
 * belong to the caller's cart - the ownership guard the security checklist
 * requires on /{id} routes.
 */
class UpdateCartItemAction
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly PriceAccess $access,
    ) {}

    public function handle(Cart $cart, int $cartItemId, int $quantity): CartItem
    {
        $this->access->assertCanBuy($cart->user_id);

        $item = $this->ownedItem($cart, $cartItemId);
        $quantity = max(1, $quantity);
        $variant = $item->variant;

        QuantityRule::of($variant)->assert($quantity, (string) $variant?->product?->name);

        if ($variant !== null && $quantity > $item->quantity) {
            $available = $variant->availableStock();

            if ($quantity > $available) {
                throw OutOfStockException::for((string) $variant->product?->name, $available);
            }
        }

        $this->carts->setItemQuantity($item, $quantity);

        return $item->refresh();
    }

    private function ownedItem(Cart $cart, int $cartItemId): CartItem
    {
        $item = $cart->items()->whereKey($cartItemId)->first();

        if (! $item instanceof CartItem) {
            throw (new ModelNotFoundException)->setModel(CartItem::class, [$cartItemId]);
        }

        return $item;
    }
}
