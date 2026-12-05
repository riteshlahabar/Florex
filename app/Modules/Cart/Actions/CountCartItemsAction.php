<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Repositories\CartRepository;

/**
 * How many units are in the visitor's cart - the header badge.
 *
 * Unlike GetCartAction this never creates a cart: a visitor with no cart, or
 * no session token yet, simply has 0.
 */
final class CountCartItemsAction
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(?int $userId, ?string $sessionToken): int
    {
        if ($userId === null && ($sessionToken === null || $sessionToken === '')) {
            return 0;
        }

        return $this->carts->countItems($userId, $sessionToken);
    }
}
