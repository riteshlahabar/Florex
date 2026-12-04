<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Repositories\CartRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class RemoveCartItemAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(Cart $cart, int $cartItemId): void
    {
        $item = $cart->items()->whereKey($cartItemId)->first();

        if (! $item instanceof CartItem) {
            throw (new ModelNotFoundException)->setModel(CartItem::class, [$cartItemId]);
        }

        $this->carts->removeItem($item);
    }
}
