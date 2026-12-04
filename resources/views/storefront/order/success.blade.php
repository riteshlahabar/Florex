{{--
 | Order received.
 |
 | This page must read as RECEIVED and AWAITING CONFIRMATION, never as
 | confirmed: placing an order creates an awaiting_confirmation record, not a
 | confirmed sale. FLOREX checks stock and date availability and then accepts
 | or rejects, and a rejection triggers a refund. That is business rule 5, and
 | wording this page as a confirmation would break it.
 --}}
@php($order = $tracking['order'])

<x-layouts.storefront title="Order received">
    <section class="inner-hero">
        <div class="container">
            <h1>Thank you - your order has been received</h1>
            <p>Order {{ $order->order_number }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container order-success">
            <p class="order-awaiting">
                {{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}
            </p>

            <p>{{ setting('checkout.confirmation_notice') }}</p>

            <h2>Delivery</h2>
            <p>
                {{ \App\Support\Dates::date($order->delivery_date) }}
                @if ($order->slot)
                    &middot; {{ $order->slot->label }}
                @endif
            </p>
            <p>
                {{ $order->recipient_name }} &middot; {{ $order->recipient_phone }}<br>
                {{ $order->full_address }}<br>
                {{ $order->area }}<br>{{ $order->pincode }}
            </p>

            <div class="summary-row summary-total">
                <span>Total paid</span><span>{{ $order->total_paise->format() }}</span>
            </div>

            <div class="order-success-actions">
                <a href="{{ route('account.orders.show', $order->order_number) }}" class="primary-btn">
                    TRACK THIS ORDER
                </a>
                <a href="{{ route('shop') }}">Continue shopping</a>
            </div>
        </div>
    </section>
</x-layouts.storefront>
