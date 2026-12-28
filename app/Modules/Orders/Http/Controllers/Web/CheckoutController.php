<?php

declare(strict_types=1);

namespace Florex\Orders\Http\Controllers\Web;

use App\Support\Exceptions\DomainRuleException;
use Florex\Cart\Actions\CalculateCartTotalsAction;
use Florex\Cart\Actions\GetCartAction;
use Florex\Cart\Http\Controllers\Web\Concerns\ResolvesCurrentCart;
use Florex\Cart\Support\CartAnalytics;
use Florex\Catalog\Actions\GetDeliveryLimitsAction;
use Florex\Customers\Actions\FindCustomerAddressAction;
use Florex\Customers\Actions\ListAddressesAction;
use Florex\Customers\Models\Address;
use Florex\Customers\Support\AddressFields;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Orders\Actions\CheckoutTotalsAction;
use Florex\Orders\Actions\FinalizeCheckoutAction;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Exceptions\OnlinePaymentUnavailableException;
use Florex\Orders\Exceptions\PriceChangedException;
use Florex\Orders\Http\Requests\Web\PlaceWebOrderRequest;
use Florex\Orders\Support\OrderAwaitsPayment;
use Florex\Orders\Support\PaymentMethods;
use Florex\Payments\Support\PaymentWording;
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
 * The coupon is applied by CheckoutCouponController, which keeps it on the cart.
 */
class CheckoutController
{
    use ResolvesCurrentCart;

    public function index(
        Request $request,
        GetCartAction $getCart,
        CalculateCartTotalsAction $calculateTotals,
        CheckoutTotalsAction $checkoutTotals,
        AvailableDatesAction $availableDates,
        GetDeliveryLimitsAction $deliveryLimits,
        ListAddressesAction $listAddresses,
        PaymentMethods $paymentMethods,
        PaymentWording $paymentWording,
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

        $chosen = $this->chosenAddress($request, $addresses);
        $totalsByAddress = $checkoutTotals->handle($cart, $addresses);

        $totals = $chosen === null ? $calculateTotals->handle($cart) : $totalsByAddress[$chosen->id];

        return view('storefront.checkout.index', [
            'cart' => $cart,
            /*
             | Quoted against the chosen address's PIN where there is one.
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
            'totals' => $totals,
            'analyticsEvent' => CartAnalytics::beginCheckout($cart, $totals),
            'totalsByAddress' => $totalsByAddress,
            'chosenAddressId' => $chosen?->id,
            'deliveryDates' => $availableDates->handle(
                $deliveryLimits->forVariants($cart->items->pluck('product_variant_id')->all()),
            ),
            'addresses' => $addresses,
            'paymentMethods' => $this->paymentMethods($paymentMethods),
            'paymentNotice' => $paymentWording->notice(),
            'paymentTestMode' => $paymentMethods->isTestMode(),
        ]);
    }

    /**
     * POST /checkout - places the order from a saved address.
     *
     * Online payment is offered only once Razorpay is configured. Every rule
     * (PIN, slot, stock, prices, minimum order, coupon) is re-checked in
     * PlaceOrderAction, and a refusal comes back to this page with its message.
     */
    public function store(
        PlaceWebOrderRequest $request,
        GetCartAction $getCart,
        FindCustomerAddressAction $findAddress,
        FinalizeCheckoutAction $finalizeCheckout,
    ): RedirectResponse {
        $userId = (int) $request->user()->id;
        $address = $findAddress->handle((int) $request->validated('address_id'), $userId);

        if ($address === null) {
            return back()->withErrors(['address_id' => 'Choose one of your saved addresses.'])->withInput();
        }

        $cart = $this->currentCart($request, $getCart);
        $legacy = AddressFields::legacyParts($address);

        try {
            $order = $finalizeCheckout->handle($cart, new PlaceOrderData(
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
                houseNumber: $legacy['house_number'],
                street: $legacy['street'],
                // Blank on an older address; PlaceOrderAction fills them in.
                city: $address->city,
                district: $address->district,
                state: $address->state,
            ));
        } catch (DomainRuleException $refused) {
            // withInput() keeps the chosen address, so the page comes back
            // quoting that address and the next attempt sends its total.
            return back()->withErrors([$this->refusedField($refused) => $refused->getMessage()])->withInput();
        }

        // `pay_now` opens Razorpay as soon as the page loads, this once.
        return redirect()->route('order.success', $order->order_number)
            ->with('pay_now', OrderAwaitsPayment::check($order));
    }

    /**
     * The address the last attempt used, else the customer's default; null for
     * a guest and for a customer with nothing saved.
     *
     * Keyed off `is_default` rather than taking the first row. The repository
     * does order defaults first, but position is not identity - the moment
     * that ordering changes for any reason, "the first address" would quietly
     * become a different address's charge.
     *
     * @param  Collection<int, Address>  $addresses
     */
    private function chosenAddress(Request $request, Collection $addresses): ?Address
    {
        return $addresses->firstWhere('id', (int) $request->old('address_id'))
            ?? $addresses->firstWhere('is_default', true);
    }

    /**
     * The checkout field a refusal belongs beside; anything about the cart as a
     * whole is shown above the form.
     */
    private function refusedField(DomainRuleException $refused): string
    {
        return match (true) {
            $refused instanceof PinNotServiceableException => 'address_id',
            $refused instanceof DateNotEligibleException => 'delivery_date',
            $refused instanceof SlotUnavailableException => 'slot_id',
            $refused instanceof OnlinePaymentUnavailableException => 'payment_method',
            $refused instanceof CouponInvalidException => 'coupon_code',
            $refused instanceof PriceChangedException => 'expected_total_paise',
            default => 'checkout',
        };
    }

    /**
     * @return array<string, array{label: string, available: bool}>
     */
    private function paymentMethods(PaymentMethods $methods): array
    {
        return collect(PaymentMethod::offered())->mapWithKeys(fn (PaymentMethod $method): array => [
            $method->value => ['label' => $method->label(), 'available' => $methods->isAvailable($method)],
        ])->all();
    }
}
