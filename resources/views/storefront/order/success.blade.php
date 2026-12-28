{{--
 | Order received, in the prototype's pages/order-success.html markup.
 |
 | This page must read as RECEIVED and AWAITING CONFIRMATION, never as
 | confirmed: placing an order creates an awaiting_confirmation record, not a
 | confirmed sale. FLOREX checks stock and date availability and then accepts
 | or rejects, and a rejection triggers a refund. That is business rule 5, so
 | the prototype's "Your order is confirmed!" heading is deliberately not
 | carried over, and every word about what happens next is an admin setting.
 | That setting is shown only until the order is confirmed.
 |
 | $paymentPrompt is set for an order that is not a paid, running one: the page
 | then asks for the payment, or says how the order ended, and thanks nobody.
 --}}
@php
    $order = $tracking['order'];
@endphp

<x-layouts.storefront :title="$paymentPrompt === null ? 'Order received' : 'Order '.$order->order_number" :events="[$analyticsEvent]">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; {{ $paymentPrompt === null ? 'Order Received' : 'Order '.$order->order_number }}</div>
            <h1>{{ $paymentPrompt['title'] ?? 'Thank you - your order has been received' }}</h1>
            <p>Order {{ $order->order_number }}</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            <div class="flow-card success-box">
                @if ($errors->any())
                    <p class="notice" role="alert">{{ $errors->first() }}</p>
                @endif
                @if ($paymentPrompt === null)
                    <div class="success-mark">✓</div>
                    <span class="flow-eyebrow">THANK YOU FOR SHOPPING WITH FLOREX</span>
                @endif
                <h2 class="flow-title success-title">
                    {{ \Florex\Orders\Support\OrderAwaitsPayment::label($order) }}
                </h2>
                @if ($paymentPrompt === null)
                    @if ($order->status === \Florex\Orders\Enums\OrderStatus::AwaitingConfirmation)
                        <p class="success-text">{{ setting('checkout.confirmation_notice') }}</p>
                    @endif
                @else
                    <p class="success-text">{{ $paymentPrompt['text'] }}</p>
                    @if ($paymentPrompt['payable'])
                        @include('storefront.order.payment')
                    @endif
                @endif
                @if ($hasTestPayment)
                    <p class="notice" role="note"><b>Test mode.</b> No money was taken for this order.</p>
                @endif

                <div class="success-meta">
                    <div><small>ORDER NUMBER</small><b>{{ $order->order_number }}</b></div>
                    <div>
                        <small>DELIVERY DATE</small>
                        <b>{{ \App\Support\Dates::date($order->delivery_date) }}@if ($order->slot) &middot; {{ $order->slot->label }}@endif</b>
                    </div>
                    {{--
                     | The money line must not claim a payment that has not
                     | happened. This is a bookmarkable GET, so an order still at
                     | pending_payment really does reach this page - and rule 3 is
                     | prepaid-only with server-side verification, so such an
                     | order has paid nothing.
                     --}}
                    <div>
                        <small>
                            @if ($order->payment_status === \Florex\Orders\Enums\PaymentStatus::Paid)
                                {{ setting('orders.total_paid_label', 'Total paid') }}
                            @else
                                {{ setting('orders.total_due_label', 'Order total') }}
                            @endif
                        </small>
                        <b>{{ $order->total_paise->format() }}</b>
                    </div>
                </div>

                <p class="success-text">
                    Delivering to {{ $order->recipient_name }} &middot; {{ $order->recipient_phone }}<br>
                    <x-address-lines :of="$order" />
                </p>

                <div class="success-actions">
                    <a class="flow-btn" href="{{ route('account.orders.show', $order->order_number) }}">TRACK THIS ORDER</a>
                    <a class="flow-btn light" href="{{ route('shop') }}">CONTINUE SHOPPING</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.storefront>
