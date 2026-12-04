<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Florex\Cart\Actions\AddToCartAction;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\ClearCartAction;
use Florex\Cart\Actions\MergeGuestCartAction;
use Florex\Cart\Actions\RemoveCartItemAction;
use Florex\Cart\Actions\UpdateCartItemAction;
use Florex\Cart\Http\Requests\AddCartItemRequest;
use Florex\Cart\Http\Requests\CartRequest;
use Florex\Cart\Http\Requests\UpdateCartItemRequest;
use Florex\Cart\Http\Resources\CartResource;
use Florex\Cart\Http\Support\CartResolver;
use Florex\Cart\Http\Support\ResolvedCart;
use Florex\Customers\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * The cart. Works signed in or as a guest.
 *
 * A guest cart is found by the `X-Cart-Token` header; an authenticated caller's
 * by user id, with the header ignored. See CartResolver for why the API cannot
 * use a session for this.
 *
 * Every endpoint returns the **whole cart** rather than just the line it
 * touched: a quantity change moves the subtotal, the discount and the delivery
 * charge, and a client that had to re-fetch to learn that would briefly show
 * stale money.
 *
 * `/cart/items/{id}` is an IDOR surface. The item id is never looked up on its
 * own - it is passed to an Action together with the resolved cart, which scopes
 * it, so another cart's line is a not-found rather than someone else's flowers.
 */
final class CartController extends Controller
{
    public function __construct(private readonly CartResolver $resolver) {}

    /**
     * GET /cart
     */
    public function show(CartRequest $request, CalculateCartTotalsAction $totals): JsonResponse
    {
        $resolved = $this->resolver->resolve($request);

        return $this->cartResponse($resolved, $request->pincode(), $totals);
    }

    /**
     * POST /cart/items
     */
    public function store(
        AddCartItemRequest $request,
        AddToCartAction $addToCart,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        // Throws VariantUnavailableException -> VARIANT_UNAVAILABLE when the
        // variant has been withdrawn since the page was rendered.
        $addToCart->handle($resolved->cart, $request->variantId(), $request->quantity());

        return $this->cartResponse($resolved, $request->pincode(), $totals, created: true);
    }

    /**
     * PATCH /cart/items/{id}
     */
    public function update(
        UpdateCartItemRequest $request,
        int $item,
        UpdateCartItemAction $updateItem,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        $updateItem->handle($resolved->cart, $item, $request->quantity());

        return $this->cartResponse($resolved, $request->pincode(), $totals);
    }

    /**
     * DELETE /cart/items/{id}
     */
    public function destroy(
        CartRequest $request,
        int $item,
        RemoveCartItemAction $removeItem,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        $removeItem->handle($resolved->cart, $item);

        return $this->cartResponse($resolved, $request->pincode(), $totals);
    }

    /**
     * DELETE /cart
     *
     * Empties the cart; it does not delete it, so the same token keeps working.
     */
    public function clear(
        CartRequest $request,
        ClearCartAction $clearCart,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        $resolved = $this->resolver->resolve($request);

        $clearCart->handle($resolved->cart);

        return $this->cartResponse($resolved, $request->pincode(), $totals);
    }

    /**
     * POST /cart/merge
     *
     * Called straight after sign-in: folds the guest cart named by the
     * X-Cart-Token header into the customer's own. Authenticated only - there
     * is nothing to merge into otherwise.
     *
     * A missing or unknown token is not an error. The customer may have signed
     * in on a device that never built a guest cart, and their own cart is still
     * the right answer.
     */
    public function merge(
        CartRequest $request,
        MergeGuestCartAction $mergeGuestCart,
        CalculateCartTotalsAction $totals,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $token = $this->resolver->tokenFrom($request);

        if ($token !== null) {
            $mergeGuestCart->handle($token, (int) $user->getAuthIdentifier());
        }

        // Resolved after the merge, so the response is the combined cart.
        return $this->cartResponse($this->resolver->resolve($request), $request->pincode(), $totals);
    }

    /**
     * One shape for every cart response.
     *
     * A newly issued guest token is returned in `meta.cart_token` and as the
     * X-Cart-Token header, so a client can read whichever it finds easier.
     */
    private function cartResponse(
        ResolvedCart $resolved,
        ?string $pincode,
        CalculateCartTotalsAction $totals,
        bool $created = false,
    ): JsonResponse {
        $cart = $this->resolver->loadForResponse($resolved->cart);

        $payload = new CartResource([
            'cart' => $cart,
            'totals' => $totals->handle($cart, $pincode),
        ]);

        $meta = $resolved->wasIssued() ? ['cart_token' => $resolved->issuedToken] : [];

        $response = $created
            ? ApiResponse::created($payload, $meta)
            : ApiResponse::data($payload, $meta);

        return $resolved->wasIssued()
            ? $response->withHeaders([CartResolver::HEADER => (string) $resolved->issuedToken])
            : $response;
    }
}
