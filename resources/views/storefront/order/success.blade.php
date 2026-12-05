{{--
 | Order received, in the prototype's pages/order-success.html markup.
 |
 | This page must read as RECEIVED and AWAITING CONFIRMATION, never as
 | confirmed: placing an order creates an awaiting_confirmation record, not a
 | confirmed sale. FLOREX checks stock and date availability and then accepts
 | or rejects, and a rejection triggers a refund. That is business rule 5, so
 | the prototype's "Your order is confirmed!" heading is deliberately not
 | carried over, and every word about what happens next is an admin setting.
 --}}
@php
    $order = $tracking['order'];
@endphp

<x-layouts.storefront title="Order received">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Order Received</div>
            <h1>Thank you - your order has been received</h1>
            <p>Order {{ $order->order_number }}</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            <div class="flow-card success-box">
                <div class="success-mark">✓</div>
                <span class="flow-eyebrow">THANK YOU FOR SHOPPING WITH FLOREX</span>
                <h2 class="flow-title success-title">
                    {{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}
                </h2>
                <p class="success-text">{{ setting('checkout.confirmation_notice') }}</p>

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
                    {{ $order->full_address }}, {{ $order->area }} &ndash; {{ $order->pincode }}
                </p>

                <div class="success-actions">
                    <a class="flow-btn" href="{{ route('account.orders.show', $order->order_number) }}">TRACK THIS ORDER</a>
                    <a class="flow-btn light" href="{{ route('shop') }}">CONTINUE SHOPPING</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.storefront>
