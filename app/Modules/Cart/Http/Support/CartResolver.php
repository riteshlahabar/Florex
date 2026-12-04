<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Support;

use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Decides which cart a request is talking about.
 *
 * Catalogue browsing and cart building work unauthenticated (see the guest
 * access note in docs/03-api/authentication.md), and the API is stateless - no
 * session cookie - so a guest cart cannot be found from the request alone. The
 * client carries an opaque token instead:
 *
 *   1. A guest with no token gets a new cart and the token in `meta.cart_token`
 *      (and the `X-Cart-Token` response header).
 *   2. The client sends it back as `X-Cart-Token` on every later cart call.
 *   3. At sign-in, `POST /cart/merge` folds that cart into the customer's.
 *
 * An authenticated caller's cart is found by user id and the header is ignored,
 * so a stale token from before sign-in cannot redirect writes to a guest cart.
 */
final readonly class CartResolver
{
    public const HEADER = 'X-Cart-Token';

    /**
     * 40 random characters. The token is the only thing standing between a
     * guest cart and anyone who guesses it, so it is not derived from anything
     * predictable like a timestamp or an id.
     */
    private const TOKEN_LENGTH = 40;

    public function __construct(private GetCartAction $getCart) {}

    public function resolve(Request $request): ResolvedCart
    {
        $userId = $this->callerId($request);

        if ($userId !== null) {
            return new ResolvedCart($this->getCart->handle($userId));
        }

        $token = $this->tokenFrom($request);

        if ($token !== null) {
            return new ResolvedCart($this->getCart->handle(null, $token));
        }

        $issued = Str::random(self::TOKEN_LENGTH);

        return new ResolvedCart($this->getCart->handle(null, $issued), $issued);
    }

    /**
     * The guest token as sent, or null. Length-checked so a junk header cannot
     * create an endless spread of one-row carts keyed by garbage.
     */
    public function tokenFrom(Request $request): ?string
    {
        $token = $request->header(self::HEADER);

        if (! is_string($token)) {
            return null;
        }

        $token = trim($token);

        return preg_match('/^[A-Za-z0-9]{'.self::TOKEN_LENGTH.'}$/', $token) === 1 ? $token : null;
    }

    /**
     * The signed-in customer, resolved through the **sanctum guard by name**.
     *
     * This must not be a bare `$request->user()`. The cart routes are open to
     * guests, so they do not carry the `auth:sanctum` middleware - and without
     * it the default guard is the session one, which returns null for a bearer
     * token. A signed-in customer would then be treated as a guest: their
     * additions would land in a guest cart, and a stale pre-sign-in token would
     * send their writes to somebody else's.
     *
     * Naming the guard works whether or not the middleware ran.
     */
    private function callerId(Request $request): ?int
    {
        $id = $request->user('sanctum')?->getAuthIdentifier();

        return $id === null ? null : (int) $id;
    }

    /**
     * Loads what a cart response needs, in one go per relation.
     */
    public function loadForResponse(Cart $cart): Cart
    {
        return $cart->load([
            'coupon',
            'items' => fn ($items) => $items->orderBy('id'),
            'items.variant.product.images',
        ]);
    }
}
