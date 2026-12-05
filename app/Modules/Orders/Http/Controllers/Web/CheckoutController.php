<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Models\Address;
use Florex\Delivery\Actions\AvailableDatesAction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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
        $cart = $this->currentCart($request, $getCart)->load('items.variant.product.images');

        // Nothing to check out is a redirect, not an empty checkout form.
        if ($cart->items->isEmpty()) {
            return redirect()->route('cart');
        }

        /*
         | This is a session-guard route: `$request->user()` reads the
         | session, and a guest genuinely has no address book. If this
         | controller is ever reused for a token-authenticated caller, name
         | the guard - `$request->user('sanctum')` - because on a route
         | without `auth:sanctum` the default guard is the session one and a
         | bearer token resolves as null, which would silently show a
         | signed-in customer an empty address book.
         */
        $addresses = $request->user() === null
            ? collect()
            : $listAddresses->handle($request->user()->id);

        return view('storefront.checkout.index', [
            'cart' => $cart,
            /*
             | Quoted against the default address's PIN where there is one.
             | CalculateCartTotalsAction charges nothing for delivery until it
             | is given a PIN, which is right for the cart - a browse-stage
             | summary with no destination. On checkout it is not: the
             | destination is known, it is on this page, and quoting "Delivery
             | ₹0" understates what the customer is about to pay.
             |
             | Advisory, like every other total here. The authoritative charge
             | is recomputed inside PlaceOrderAction against the address
             | actually chosen, and a total that moved between the quote and
             | the pay button raises PriceChangedException rather than
             | charging silently.
             */
            'totals' => $calculateTotals->handle($cart, $this->defaultPincode($addresses)),
            'deliveryDates' => $availableDates->handle(),
            'addresses' => $addresses,
            'paymentMethods' => $settings->json('checkout.payment_methods'),
        ]);
    }

    /**
     * The PIN of the customer's default address, or null for a guest and for a
     * customer with nothing saved.
     *
     * Keyed off `is_default` rather than taking the first row. The repository
     * does order defaults first, but position is not identity - the moment
     * that ordering changes for any reason, "the first address" would quietly
     * become a different address's PIN.
     *
     * @param  Collection<int, Address>  $addresses
     */
    private function defaultPincode(Collection $addresses): ?string
    {
        $default = $addresses->firstWhere('is_default', true);

        return $default instanceof Address ? $default->pincode : null;
    }
}
