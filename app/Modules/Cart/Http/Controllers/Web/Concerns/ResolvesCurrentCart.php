<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Web\Concerns;

use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Finding the visitor's cart on the web.
 *
 * A signed-in customer's cart is keyed by user id. A guest's is keyed by an
 * opaque token held in the session, so a guest cart survives a page load but
 * cannot be guessed or addressed by anyone else. The token is minted here on
 * first need and merged into the user's cart at sign-in by
 * MergeGuestCartAction.
 */
trait ResolvesCurrentCart
{
    private const GUEST_TOKEN_KEY = 'florex.cart_token';

    protected function currentCart(Request $request, GetCartAction $getCart): Cart
    {
        $userId = $request->user()?->id;

        if ($userId !== null) {
            return $getCart->handle($userId);
        }

        return $getCart->handle(null, $this->guestToken($request));
    }

    protected function guestToken(Request $request): string
    {
        $token = $request->session()->get(self::GUEST_TOKEN_KEY);

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            $request->session()->put(self::GUEST_TOKEN_KEY, $token);
        }

        return $token;
    }
}
