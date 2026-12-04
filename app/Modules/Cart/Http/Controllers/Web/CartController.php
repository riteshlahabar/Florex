<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Web;

use Florex\Cart\Actions\AddToCartAction;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Actions\RemoveCartItemAction;
use Florex\Cart\Actions\UpdateCartItemAction;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Cart\Http\Requests\Web\AddToCartRequest;
use Florex\Cart\Http\Requests\Web\UpdateCartItemRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The cart.
 *
 * Totals are recalculated by the Action on every render rather than read from
 * a stored figure, so a price change, an expired coupon or a changed PIN can
 * never leave a stale total on screen.
 *
 * Every write resolves the visitor's own cart first and passes it to the
 * Action, which only touches items belonging to that cart - so an item id
 * from another visitor's cart cannot be edited or removed through these
 * routes.
 */
class CartController
{
    use ResolvesCurrentCart;

    public function index(
        Request $request,
        GetCartAction $getCart,
        CalculateCartTotalsAction $calculateTotals,
    ): View {
        $cart = $this->currentCart($request, $getCart);

        return view('storefront.cart.index', [
            'cart' => $cart->load('items.variant.product'),
            'totals' => $calculateTotals->handle($cart),
        ]);
    }

    public function store(
        AddToCartRequest $request,
        GetCartAction $getCart,
        AddToCartAction $addToCart,
    ): RedirectResponse {
        $cart = $this->currentCart($request, $getCart);

        try {
            $addToCart->handle($cart, $request->variantId(), $request->quantity());
        } catch (VariantUnavailableException $e) {
            return back()->withErrors(['variant_id' => $e->getMessage()]);
        }

        return redirect()
            ->route('cart')
            ->with('status', 'Added to your cart.');
    }

    public function update(
        int $item,
        UpdateCartItemRequest $request,
        GetCartAction $getCart,
        UpdateCartItemAction $updateItem,
    ): RedirectResponse {
        $updateItem->handle(
            $this->currentCart($request, $getCart),
            $item,
            $request->quantity(),
        );

        return redirect()->route('cart');
    }

    public function destroy(
        int $item,
        Request $request,
        GetCartAction $getCart,
        RemoveCartItemAction $removeItem,
    ): RedirectResponse {
        $removeItem->handle($this->currentCart($request, $getCart), $item);

        return redirect()
            ->route('cart')
            ->with('status', 'Item removed.');
    }
}
