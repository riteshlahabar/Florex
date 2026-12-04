<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Repositories\CartRepository;

/**
 * Empties the cart and drops the coupon. Called after a successful placement.
 */
class ClearCartAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(Cart $cart): void
    {
        $this->carts->clearItems($cart);
    }
}
