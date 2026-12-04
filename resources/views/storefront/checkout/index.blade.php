{{--
 | Checkout: customer details, delivery scheduling, coupon and the prepaid
 | payment choice.
 |
 | Advance booking only, so the date list is the Action's answer, not a free
 | date picker: minimum lead time, maximum advance window and blackout dates
 | are all already applied to it (business rule 1). Time slots belong to a
 | chosen date and can sell out, so they are loaded for the date the customer
 | picks rather than baked in here (business rule 4).
 |
 | Placing the order is not wired yet - it needs the Razorpay keys the client
 | has still to supply, and an order must never exist without a
 | server-verified payment (business rule 3).
 --}}
<x-layouts.storefront title="Checkout">
    <x-storefront.breadcrumbs :trail="[['label' => 'Cart', 'url' => route('cart')], ['label' => 'Checkout']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Checkout</h1>
        </div>
    </section>

    <section class="section">
        <div class="container checkout-layout">
            <div class="checkout-main">
                <p class="checkout-notice">{{ setting('checkout.notice_text') }}</p>

                <h2>Delivery address</h2>

                @if ($addresses->isEmpty())
                    <p>
                        You have no saved addresses.
                        <a href="{{ route('account.addresses') }}">Add a delivery address</a>
                        to continue.
                    </p>
                @else
                    <div class="address-list">
                        @foreach ($addresses as $address)
                            <article class="address-card">
                                <b>{{ $address->label }}</b>
                                @if ($address->is_default)
                                    <span class="address-default">Default</span>
                                @endif
                                <p>
                                    {{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}<br>
                                    {{ $address->full_address }}<br>
                                    {{ $address->area }}<br>{{ $address->pincode }}
                                </p>
                            </article>
                        @endforeach
                    </div>
                @endif

                <h2>Delivery date</h2>

                @if ($deliveryDates === [])
                    <p>No delivery dates are available at the moment. Please contact FLOREX.</p>
                @else
                    <ul class="delivery-dates">
                        @foreach ($deliveryDates as $date)
                            <li>{{ $date['date'] }}</li>
                        @endforeach
                    </ul>
                    <p class="delivery-note">
                        Time slots are shown for the date you choose, because slot
                        capacity is limited and can sell out.
                    </p>
                @endif

                <h2>Payment</h2>
                <p class="checkout-notice">{{ setting('checkout.prepaid_notice') }}</p>

                <ul class="payment-methods">
                    @foreach ($paymentMethods as $method => $label)
                        <li>{{ $label }}</li>
                    @endforeach
                </ul>
            </div>

            <aside class="checkout-summary">
                <h3>Order summary</h3>

                @foreach ($cart->items as $item)
                    <div class="summary-row">
                        <span>{{ $item->variant->product->name }} &times; {{ $item->quantity }}</span>
                        <span>{{ $item->unit_price_paise->format() }}</span>
                    </div>
                @endforeach

                <div class="summary-row"><span>Subtotal</span><span>{{ $totals->subtotal->format() }}</span></div>

                @if (! $totals->discount->isZero())
                    <div class="summary-row"><span>Discount</span><span>-{{ $totals->discount->format() }}</span></div>
                @endif

                <div class="summary-row"><span>Delivery</span><span>{{ $totals->deliveryCharge->format() }}</span></div>

                @if (! $totals->tax->isZero())
                    <div class="summary-row"><span>Tax</span><span>{{ $totals->tax->format() }}</span></div>
                @endif

                <div class="summary-row summary-total"><span>Total</span><span>{{ $totals->total->format() }}</span></div>

                <p class="checkout-notice">{{ setting('checkout.confirmation_notice') }}</p>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
