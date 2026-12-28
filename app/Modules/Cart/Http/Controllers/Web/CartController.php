<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Web;

use Florex\Cart\Actions\AddToCartAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Actions\RemoveCartItemAction;
use Florex\Cart\Actions\UpdateCartItemAction;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Cart\Http\Requests\Web\AddToCartRequest;
use Florex\Cart\Http\Requests\Web\UpdateCartItemRequest;
use Florex\Cart\Support\CartAnalytics;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Exceptions\QuantityNotAllowedException;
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

    /**
     * The lines and totals are CartManager's (Livewire), which renders
     * server-side on this request too.
     */
    public function index(): View
    {
        return view('storefront.cart.index');
    }

    public function store(
        AddToCartRequest $request,
        GetCartAction $getCart,
        AddToCartAction $addToCart,
    ): RedirectResponse {
        $cart = $this->currentCart($request, $getCart);

        try {
            $line = $addToCart->handle($cart, $request->variantId(), $request->quantity());
        } catch (QuantityNotAllowedException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        } catch (VariantUnavailableException|OutOfStockException $e) {
            return back()->withErrors(['variant_id' => $e->getMessage()]);
        }

        CartAnalytics::addToCart($line, $request->quantity())->flash();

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
        try {
            $updateItem->handle($this->currentCart($request, $getCart), $item, $request->quantity());
        } catch (OutOfStockException|QuantityNotAllowedException $e) {
            return redirect()->route('cart')->withErrors(['quantity' => $e->getMessage()]);
        }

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
