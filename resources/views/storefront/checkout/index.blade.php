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
 | Every control belongs to the one #place-order form (HTML `form=` attribute),
 | because the delivery-schedule step is a Livewire component with its own
 | markup. Online payment is the only method, open once Razorpay is configured;
 | it is taken on the next page, after the order is placed.
 | Every rule is re-checked by PlaceOrderAction, and a refusal returns here with
 | its message.
 --}}
<x-layouts.storefront title="Checkout" :events="[$analyticsEvent]">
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
        <form id="place-order" method="post" action="{{ route('checkout.store') }}">
            @csrf
            {{-- First in the form, so Enter in a text field never places an order or removes a coupon. --}}
            <button type="submit" disabled hidden></button>
            <input type="hidden" name="expected_total_paise" value="{{ $totals->total->paise }}">
        </form>
        {{-- Only what is about the whole cart (stock, coupon, minimum); the rest sits by its own field. --}}
        @error('checkout')
            <div class="container" data-invalid="true"><div class="notice" role="alert">{{ $message }}</div></div>
        @enderror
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
                        <div data-invalid="{{ $errors->has('address_id') ? 'true' : 'false' }}">
                        @foreach ($addresses as $address)
                            <label class="payment-choice">
                                {{-- The amounts for this address's PIN; checkout-total.js shows them when it is chosen. --}}
                                <input type="radio" name="address_id" form="place-order" value="{{ $address->id }}" @checked($address->id === $chosenAddressId)
                                       data-delivery="{{ $totalsByAddress[$address->id]->deliveryCharge->format() }}"
                                       data-total="{{ $totalsByAddress[$address->id]->total->format() }}"
                                       data-total-paise="{{ $totalsByAddress[$address->id]->total->paise }}">
                                <span>
                                    <b>{{ $address->label }}</b>
                                    @if ($address->is_default)<small class="address-default">Default</small>@endif
                                    <br>
                                    <small class="muted">
                                        {{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}<br>
                                        <x-address-lines :of="$address" />
                                    </small>
                                </span>
                            </label>
                        @endforeach
                        <x-form.error name="address_id" />
                        </div>
                        <a class="account-link" href="{{ route('account.addresses') }}">Manage addresses &rarr;</a>
                    @endif
                </section>

                {{-- Date, then that date's live slots (CheckoutForm; a GET round trip without JS). --}}
                <livewire:storefront.checkout-form :dates="$deliveryDates" :selected="old('delivery_date', request()->query('delivery_date'))" :selected-slot="old('slot_id')" />

                <section class="checkout-section">
                    <h2>03 &nbsp; Payment method</h2>

                    @php
                        $firstAvailable = collect($paymentMethods)->filter(fn (array $m): bool => $m['available'])->keys()->first();
                    @endphp
                    <div data-invalid="{{ $errors->has('payment_method') ? 'true' : 'false' }}">
                    @foreach ($paymentMethods as $method => $option)
                        <label class="payment-choice">
                            <input type="radio" name="payment_method" form="place-order" value="{{ $method }}"
                                   @disabled(! $option['available']) @checked(old('payment_method', $firstAvailable) === $method)>
                            <span>
                                <b>{{ $option['label'] }}</b>
                                @unless ($option['available'])<br><small class="muted">Not available yet</small>@endunless
                            </span>
                        </label>
                    @endforeach
                    <x-form.error name="payment_method" />
                    </div>

                    <div class="field" data-invalid="{{ $errors->has('special_instructions') ? 'true' : 'false' }}">
                        <label for="special_instructions">Note for the florist (optional)</label>
                        <input id="special_instructions" name="special_instructions" form="place-order" maxlength="500" value="{{ old('special_instructions') }}">
                        <x-form.error name="special_instructions" />
                    </div>

                    @if ($paymentTestMode)
                        <p class="notice" role="note"><b>Test mode.</b> No payment is asked for and no money is taken.</p>
                    @endif
                    <p class="muted checkout-hint">{{ $paymentNotice }}</p>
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
                                @php($unit = \Florex\Catalog\Enums\VariantUnit::of($item->variant->unit))
                                <small>{{ $item->variant->name }} &middot; {{ $unit->quantity($item->quantity) }} &times; {{ $item->unit_price_paise->format() }} <span class="price-unit">/ {{ $unit->label() }}</span></small>
                            </div>
                            <strong>{{ $item->unit_price_paise->times($item->quantity)->format() }}</strong>
                        </div>
                    @endforeach

                    @include('storefront.checkout.coupon')

                    <div class="checkout-total-row"><span>Subtotal</span><b>{{ $totals->subtotal->format() }}</b></div>
                    @if (! $totals->discount->isZero())
                        <div class="checkout-total-row"><span>Coupon discount</span><b>&minus; {{ $totals->discount->format() }}</b></div>
                    @endif
                    <div class="checkout-total-row"><span>Delivery charges</span><b data-checkout-delivery>{{ $totals->deliveryCharge->format() }}</b></div>
                    @if (! $totals->tax->isZero())
                        <div class="checkout-total-row"><span>Tax</span><b>{{ $totals->tax->format() }}</b></div>
                    @endif
                    <div data-invalid="{{ $errors->has('expected_total_paise') ? 'true' : 'false' }}">
                        <div class="checkout-total-row grand"><span>Total payable</span><b data-checkout-total>{{ $totals->total->format() }}</b></div>
                        <x-form.error name="expected_total_paise" />
                    </div>

                    @if ($totals->freeDeliveryThreshold !== null && $totals->deliveryCharge->paise > 0)
                        <p class="muted checkout-hint">Free delivery on orders of {{ $totals->freeDeliveryThreshold->format() }} or more.</p>
                    @endif
                    @unless ($totals->meetsMinimum())
                        <p class="notice" role="alert">The minimum order is {{ $totals->minimumOrder->format() }}. Please add a little more to your cart.</p>
                    @endunless
                    <button class="btn-primary checkout-submit" type="submit" form="place-order" @disabled($addresses->isEmpty() || $firstAvailable === null || ! $totals->meetsMinimum())>
                        PLACE ORDER &middot; <span data-checkout-total>{{ $totals->total->format() }}</span>
                    </button>
                    <p class="secure-note">♧ &nbsp; Delivery date, slot, stock and prices are checked again when you place the order.</p>
                </section>

                <div class="notice">{{ setting('checkout.confirmation_notice') }}</div>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
