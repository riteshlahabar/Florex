<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Support;

use Florex\Cart\Models\Cart;

/**
 * The cart this request is about, and - for a guest whose cart was just created
 * - the token the client must send back to find it again.
 */
final readonly class ResolvedCart
{
    public function __construct(
        public Cart $cart,
        public ?string $issuedToken = null,
    ) {}

    /**
     * A token is echoed only on the request that created the cart. After that
     * the client already has it.
     */
    public function wasIssued(): bool
    {
        return $this->issuedToken !== null;
    }
}
