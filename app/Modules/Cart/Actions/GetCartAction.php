<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Repositories\CartRepository;

/**
 * Resolves the cart for the current customer, or by session token for a guest,
 * creating one if there is none yet.
 */
class GetCartAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(?int $userId, ?string $sessionToken = null): Cart
    {
        $cart = $userId !== null
            ? $this->carts->findForUser($userId)
            : ($sessionToken !== null ? $this->carts->findForSession($sessionToken) : null);

        return $cart ?? $this->carts->create($userId, $sessionToken);
    }
}
