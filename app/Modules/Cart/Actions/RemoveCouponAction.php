<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Repositories\CartRepository;

class RemoveCouponAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(Cart $cart): void
    {
        $this->carts->setCoupon($cart, null);
    }
}
