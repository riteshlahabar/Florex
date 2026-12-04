<?php

declare(strict_types=1);

namespace Florex\Cart\Http\Controllers\Web;

use Florex\Cart\Actions\AddToWishlistAction;
use Florex\Cart\Actions\ListWishlistAction;
use Florex\Cart\Actions\RemoveFromWishlistAction;
use Florex\Cart\Http\Requests\Web\WishlistRequest;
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
    public function index(Request $request, ListWishlistAction $listWishlist): View
    {
        return view('storefront.account.wishlist', [
            'wishlist' => $listWishlist->handle($request->user()->id),
        ]);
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
