<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Web;

use Florex\Cart\Actions\AddToWishlistAction;
use Florex\Cart\Actions\FindWishlistVariantAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Actions\ListWishlistAction;
use Florex\Cart\Actions\MoveWishlistItemToCartAction;
use Florex\Cart\Actions\RemoveFromWishlistAction;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Cart\Http\Requests\Web\WishlistRequest;
use Florex\Cart\Models\Wishlist;
use Florex\Cart\Support\CartAnalytics;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Customers\Support\PriceAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The customer's wishlist. It holds products rather than variants: it records
 * interest, not a priced choice.
 *
 * Every Action takes the authenticated user's id, so the list and each write
 * can only ever be the signed-in customer's own.
 */
class WishlistController
{
    use ResolvesCurrentCart;

    public function index(
        Request $request,
        ListWishlistAction $listWishlist,
        FindWishlistVariantAction $findVariant,
        PriceAccess $access,
    ): View {
        $wishlist = $listWishlist->handle($request->user()->id);

        return view('storefront.account.wishlist', [
            'wishlist' => $wishlist,
            // The saved products that can go to the cart now; none until the account is approved.
            'movable' => $access->visible()
                ? $wishlist->getCollection()
                    ->filter(fn (Wishlist $entry): bool => $findVariant->handle($entry->product) !== null)
                    ->pluck('product_id')
                    ->all()
                : [],
        ]);
    }

    /**
     * POST /account/wishlist/{product}/cart
     */
    public function moveToCart(
        int $product,
        Request $request,
        GetCartAction $getCart,
        MoveWishlistItemToCartAction $move,
    ): RedirectResponse {
        try {
            $line = $move->handle($this->currentCart($request, $getCart), $request->user()->id, $product);
        } catch (VariantUnavailableException|OutOfStockException $e) {
            return back()->with('status', $e->getMessage());
        }

        CartAnalytics::addToCart($line, 1)->flash();

        return redirect()->route('cart')->with('status', 'Moved to your cart.');
    }

    public function store(WishlistRequest $request, AddToWishlistAction $addToWishlist): RedirectResponse
    {
        $addToWishlist->handle($request->user()->id, $request->productId());

        return back()->with('status', 'Saved to your wishlist.');
    }

    public function destroy(
        int $product,
        Request $request,
        RemoveFromWishlistAction $removeFromWishlist,
    ): RedirectResponse {
        $removeFromWishlist->handle($request->user()->id, $product);

        return back()->with('status', 'Removed from your wishlist.');
    }
}
