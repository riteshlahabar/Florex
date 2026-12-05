{{--
 | Checkout, in the prototype's pages/checkout.html markup: numbered sections
 | for address, delivery schedule and payment, with the summary card beside.
 |
 | Advance booking only, so the date list is the Action's answer, not a free
 | date picker: minimum lead time, maximum advance window and blackout dates
 | are all already applied to it (business rule 1). Time slots belong to a
 | chosen date and can sell out, so they are loaded for the date the customer
 | picks rather than baked in here (business rule 4).
 |
 | Placing the order is not wired yet - it needs the Razorpay keys the client
 | has still to supply, and an order must never exist without a
 | server-verified payment (business rule 3). Until then the controls are
 | shown but nothing submits.
 --}}
<x-layouts.storefront title="Checkout">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp;
                <a href="{{ route('cart') }}">Cart</a> &nbsp;&rsaquo;&nbsp; Checkout
            </div>
            <h1>Secure Checkout</h1>
            <p>Complete your details and schedule your FLOREX delivery.</p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container checkout-layout">
            <div>
                <section class="checkout-section">
                    <h2>01 &nbsp; Delivery address</h2>

                    @if ($addresses->isEmpty())
                        <p class="muted">
                            You have no saved addresses.
                            <a href="{{ route('account.addresses') }}">Add a delivery address</a>
                            to continue.
                        </p>
                    @else
                        @foreach ($addresses as $address)
                            <label class="payment-choice">
                                <input type="radio" name="address_id" value="{{ $address->id }}" @checked($address->is_default)>
                                <span>
                                    <b>{{ $address->label }}</b>
                                    @if ($address->is_default)<small class="address-default">Default</small>@endif
                                    <br>
                                    <small class="muted">
                                        {{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}<br>
                                        {{ $address->full_address }}, {{ $address->area }} &ndash; {{ $address->pincode }}
                                    </small>
                                </span>
                            </label>
                        @endforeach
                        <a class="account-link" href="{{ route('account.addresses') }}">Manage addresses &rarr;</a>
                    @endif
                </section>

                <section class="checkout-section">
                    <h2>02 &nbsp; Delivery schedule</h2>

                    @if ($deliveryDates === [])
                        <p class="muted">No delivery dates are available at the moment. Please contact FLOREX.</p>
                    @else
                        <div class="form-grid">
                            <div class="field">
                                <label for="delivery_date">Preferred delivery date <span class="required-mark">*</span></label>
                                <select id="delivery_date" name="delivery_date">
                                    @foreach ($deliveryDates as $date)
                                        <option>{{ $date['date'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="slot_id">Delivery time slot <span class="required-mark">*</span></label>
                                <select id="slot_id" name="slot_id" disabled>
                                    <option value="">Choose a date first</option>
                                </select>
                            </div>
                        </div>
                        <p class="muted checkout-hint">
                            Time slots are shown for the date you choose, because slot
                            capacity is limited and can sell out.
                        </p>
                    @endif

                    <p class="muted checkout-hint">{{ setting('checkout.notice_text') }}</p>
                </section>

                <section class="checkout-section">
                    <h2>03 &nbsp; Payment method</h2>

                    @foreach ($paymentMethods as $method => $label)
                        <label class="payment-choice">
                            <input type="radio" name="payment_method" value="{{ $method }}" @checked($loop->first)>
                            <span><b>{{ $label }}</b></span>
                        </label>
                    @endforeach

                    <p class="muted checkout-hint">{{ setting('checkout.prepaid_notice') }}</p>
                </section>
            </div>

            <aside class="checkout-summary">
                <section class="checkout-section">
                    <h2>Order summary</h2>

                    @foreach ($cart->items as $item)
                        @php
                            $product = $item->variant->product;
                            $image = $product->images->first();
                        @endphp
                        <div class="checkout-product">
                            @if ($image)
                                <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $product->name }}">
                            @else
                                <span class="cart-line-placeholder small">✿</span>
                            @endif
                            <div>
                                <b>{{ $product->name }}</b>
                                <small>{{ $item->variant->name }} &middot; Qty {{ $item->quantity }} &times; {{ $item->unit_price_paise->format() }}</small>
                            </div>
                            <strong>{{ $item->unit_price_paise->times($item->quantity)->format() }}</strong>
                        </div>
                    @endforeach

                    <div class="checkout-total-row"><span>Subtotal</span><b>{{ $totals->subtotal->format() }}</b></div>
                    @if (! $totals->discount->isZero())
                        <div class="checkout-total-row"><span>Coupon discount</span><b>&minus; {{ $totals->discount->format() }}</b></div>
                    @endif
                    <div class="checkout-total-row"><span>Delivery charges</span><b>{{ $totals->deliveryCharge->format() }}</b></div>
                    @if (! $totals->tax->isZero())
                        <div class="checkout-total-row"><span>Tax</span><b>{{ $totals->tax->format() }}</b></div>
                    @endif
                    <div class="checkout-total-row grand"><span>Total payable</span><b>{{ $totals->total->format() }}</b></div>

                    <button class="btn-primary checkout-submit" type="button" disabled>
                        PLACE ORDER &amp; PAY {{ $totals->total->format() }}
                    </button>
                    <p class="secure-note">♧ &nbsp; Secure checkout &middot; Online prepaid payment</p>
                </section>

                <div class="notice">{{ setting('checkout.confirmation_notice') }}</div>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
