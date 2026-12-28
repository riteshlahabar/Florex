@php
    $order = $tracking['order'];
    $timeline = $tracking['timeline'];
@endphp

<x-account.shell :title="'Order '.$order->order_number" active="orders"
    intro="Review your order items, payment summary and delivery progress."
    :error-title="$errors->has('order') ? 'This order could not be cancelled' : 'About your payment'">
    {{-- Not paid yet, or ended: OrderPaymentPrompt. Pay now only while it can still be paid. --}}
    @if ($paymentPrompt !== null)
        <section class="account-panel">
            <h3>{{ $paymentPrompt['title'] }}</h3>
            <p class="account-panel-text">{{ $paymentPrompt['text'] }}</p>
            @if ($paymentPrompt['payable'])
                @include('storefront.order.payment')
            @endif
        </section>
    @endif

    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Order {{ $order->order_number }}</h3>
            <x-account.status-pill :status="$order->status" :order="$order" />
        </div>
        <div class="order-facts">
            <div><small>ORDER DATE</small><b>{{ \App\Support\Dates::date($order->placed_at ?? $order->created_at) }}</b></div>
            <div><small>DELIVERY DATE</small><b>{{ \App\Support\Dates::date($order->delivery_date) }}</b></div>
            <div><small>DELIVERY SLOT</small><b>{{ $order->slot?->label ?? '—' }}</b></div>
        </div>

        @if ($order->rejection_reason)
            <p class="order-rejected">{{ $order->rejection_reason }}</p>
        @endif
    </section>

    <section class="account-panel">
        <h3>Delivery progress</h3>
        <div class="timeline">
            @foreach ($timeline as $entry)
                <div class="timeline-step">
                    <span class="timeline-dot">✓</span>
                    <div>
                        <strong>{{ \Florex\Orders\Support\OrderAwaitsPayment::stepLabel($entry) }}</strong>
                        <small>{{ \App\Support\Dates::dateTime($entry->created_at) }}@if ($entry->note) &middot; {{ $entry->note }}@endif</small>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="account-panel">
        <h3>Items in this order</h3>
        @foreach ($order->items as $item)
            @php
                $image = $item->variant?->product?->images->first();
            @endphp
            <div class="order-product">
                @if ($image)
                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $item->product_name }}">
                @endif
                <div style="flex:1">
                    <b>{{ $item->product_name }}</b>
                    <small>{{ $item->variant_name }} &middot; Qty {{ \Florex\Catalog\Enums\VariantUnit::of($item->unit)->quantity($item->quantity) }}</small>
                    {{-- $reviewed is null unless the order is delivered or completed. --}}
                    @php($reviewProduct = $item->variant?->product)
                    @if (($reviewed ?? null) !== null && $reviewProduct?->isOnSale())
                        @if (isset($reviewed[$reviewProduct->id]))
                            <small class="order-review-done">&#10003; {{ \Florex\Catalog\Support\ReviewCopy::get('reviewed_label') }}</small>
                        @else
                            <a class="order-review-link" href="{{ route('product', $reviewProduct->slug) }}#write-review">{{ \Florex\Catalog\Support\ReviewCopy::get('form_title') }}</a>
                        @endif
                    @endif
                </div>
                <b>{{ $item->unit_price_paise->format() }} <small class="price-unit">/ {{ \Florex\Catalog\Enums\VariantUnit::of($item->unit)->label() }}</small></b>
            </div>
        @endforeach

        <hr class="order-rule">
        <div class="order-sum"><span>Subtotal</span><b>{{ $order->subtotal_paise->format() }}</b></div>
        @if (! $order->discount_paise->isZero())
            <div class="order-sum"><span>Discount</span><b>-{{ $order->discount_paise->format() }}</b></div>
        @endif
        <div class="order-sum"><span>Delivery</span><b>{{ $order->delivery_charge_paise->format() }}</b></div>
        @if (! $order->tax_paise->isZero())
            <div class="order-sum"><span>Tax</span><b>{{ $order->tax_paise->format() }}</b></div>
        @endif
        <div class="order-sum total"><b>Total</b><b>{{ $order->total_paise->format() }}</b></div>
        <div class="order-sum"><span>Payment</span><b>{{ \Florex\Orders\Support\OrderPaymentLabel::for($order) }}</b></div>
        @if ($hasTestPayment)
            <p class="notice" role="note"><b>Test mode.</b> No money was taken for this order.</p>
        @endif
    </section>

    <section class="account-panel">
        <h3>Delivery address</h3>
        <p class="account-panel-text">
            {{ $order->recipient_name }}<br>
            <x-address-lines :of="$order" /><br>
            {{ $order->recipient_phone }}
        </p>
        @if ($order->special_instructions)
            <p class="account-panel-text"><b>Instructions:</b> {{ $order->special_instructions }}</p>
        @endif
    </section>

    {{-- $canCancel: CustomerCancellationRule, the rule CancelOrderAction enforces. --}}
    @if ($canCancel)
        <section class="account-panel">
            <h3>Change of plans?</h3>
            <form method="post" action="{{ route('account.orders.cancel', $order->order_number) }}" class="inline-form">
                @csrf
                <button type="submit" class="account-btn light">Cancel this order</button>
            </form>
        </section>
    @elseif ($order->cancellation_requested_at !== null)
        <section class="account-panel">
            <h3>Cancellation requested</h3>
            <p>You asked to cancel on {{ \App\Support\Dates::dateTime($order->cancellation_requested_at) }}. FLOREX will confirm.</p>
        </section>
    @elseif (in_array($order->status, \Florex\Orders\Enums\OrderStatus::cancellationRequestStatuses(), true))
        <section class="account-panel">
            <h3>Change of plans?</h3>
            <p>FLOREX has started preparing this order, so cancelling needs their approval.</p>
            <form method="post" action="{{ route('account.orders.cancel', $order->order_number) }}" class="cancel-form">
                @csrf
                <label for="cancel-reason" class="sr-only">Reason</label>
                <input id="cancel-reason" class="form-control" name="reason" maxlength="500" placeholder="Why do you want to cancel? (optional)">
                <button type="submit" class="account-btn light">Request cancellation</button>
            </form>
        </section>
    @endif
</x-account.shell>
