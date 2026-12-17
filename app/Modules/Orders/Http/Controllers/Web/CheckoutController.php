<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use App\Support\Exceptions\DomainRuleException;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\ClearCartAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Models\Address;
use Florex\Customers\Repositories\AddressRepository;
use Florex\Customers\Support\AddressDefaults;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Http\Requests\Web\PlaceWebOrderRequest;
use Florex\Payments\Support\RazorpayConfig;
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
            'paymentMethods' => $this->paymentMethods($settings),
        ]);
    }

    /**
     * POST /checkout - places the order from a saved address.
     *
     * Cash on delivery goes to FLOREX for approval; online payment is offered
     * only once Razorpay keys are configured. Every rule (PIN, slot, stock,
     * prices, minimum order, coupon) is re-checked in PlaceOrderAction, and a
     * refusal comes back to this page with its message.
     */
    public function store(
        PlaceWebOrderRequest $request,
        GetCartAction $getCart,
        AddressRepository $addresses,
        PlaceOrderAction $placeOrder,
        ClearCartAction $clearCart,
    ): RedirectResponse {
        $userId = (int) $request->user()->id;
        $address = $addresses->findForUser((int) $request->validated('address_id'), $userId);

        if ($address === null) {
            return back()->withErrors(['address_id' => 'Choose one of your saved addresses.'])->withInput();
        }

        if ($request->paymentMethod() === PaymentMethod::Razorpay && ! RazorpayConfig::isConfigured()) {
            return back()->withErrors(['payment_method' => 'Online payment is not available yet. Please choose cash on delivery.'])->withInput();
        }

        $cart = $this->currentCart($request, $getCart);

        try {
            $order = $placeOrder->handle($cart, new PlaceOrderData(
                userId: $userId,
                cartId: $cart->id,
                deliveryDate: $request->deliveryDate(),
                deliverySlotId: (int) $request->validated('slot_id'),
                recipientName: $address->recipient_name,
                recipientPhone: $address->recipient_phone,
                pincode: $address->pincode,
                area: $address->area,
                landmark: $address->landmark,
                fullAddress: $address->full_address,
                specialInstructions: $request->validated('special_instructions'),
                expectedTotalPaise: (int) $request->validated('expected_total_paise'),
                paymentMethod: $request->paymentMethod(),
                houseNumber: $address->house_number,
                street: $address->street,
                city: $address->city ?? AddressDefaults::CITY,
                state: $address->state ?? AddressDefaults::STATE,
            ));
        } catch (DomainRuleException $refused) {
            return back()->withErrors(['checkout' => $refused->getMessage()])->withInput();
        }

        $clearCart->handle($cart);

        return redirect()->route('order.success', $order->order_number);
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

    /**
     * @return array<string, array{label: string, available: bool}>
     */
    private function paymentMethods(SettingsRepository $settings): array
    {
        return [
            PaymentMethod::Razorpay->value => ['label' => PaymentMethod::Razorpay->label(), 'available' => RazorpayConfig::isConfigured()],
            PaymentMethod::Cod->value => ['label' => PaymentMethod::Cod->label(), 'available' => $settings->boolean(PlaceOrderAction::COD_SETTING, true)],
        ];
    }
}
