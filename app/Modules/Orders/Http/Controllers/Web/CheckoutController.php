<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Delivery\Actions\AvailableDatesAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The checkout screen: customer details, delivery scheduling, coupon and the
 * prepaid payment choice.
 *
 * Only the selectable dates are resolved here. Slots belong to a chosen date,
 * and their capacity can sell out between a render and a submit, so they are
 * loaded for the date the customer actually picks rather than baked into this
 * page - business rule 4.
 *
 * Placing the order is deliberately not implemented yet: it needs the
 * Razorpay keys the client has still to supply, and an order must never be
 * created without a server-verified payment (business rule 3).
 */
class CheckoutController
{
    use ResolvesCurrentCart;

    public function index(
        Request $request,
        GetCartAction $getCart,
        CalculateCartTotalsAction $calculateTotals,
        AvailableDatesAction $availableDates,
        ListAddressesAction $listAddresses,
        SettingsRepository $settings,
    ): View|RedirectResponse {
        $cart = $this->currentCart($request, $getCart)->load('items.variant.product');

        // Nothing to check out is a redirect, not an empty checkout form.
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart');
        }

        return view('storefront.checkout.index', [
            'cart' => $cart,
            'totals' => $calculateTotals->handle($cart),
            'deliveryDates' => $availableDates->handle(),
            /*
             | This is a session-guard route: `$request->user()` reads the
             | session, and a guest genuinely has no address book. If this
             | controller is ever reused for a token-authenticated caller,
             | name the guard - `$request->user('sanctum')` - because on a
             | route without `auth:sanctum` the default guard is the session
             | one and a bearer token resolves as null, which would silently
             | show a signed-in customer an empty address book.
             */
            'addresses' => $request->user() === null
                ? collect()
                : $listAddresses->handle($request->user()->id),
            'paymentMethods' => $settings->json('checkout.payment_methods'),
        ]);
    }
}
