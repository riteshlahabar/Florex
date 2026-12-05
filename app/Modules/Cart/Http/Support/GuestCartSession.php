<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Support;

/**
 * Where a web guest's cart token lives in the session. Named once so the cart
 * controllers that mint it and the header badge that reads it cannot drift.
 */
final class GuestCartSession
{
    public const KEY = 'florex.cart_token';
}
