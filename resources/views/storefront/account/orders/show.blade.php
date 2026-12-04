@php
    $order = $tracking['order'];
    $timeline = $tracking['timeline'];
@endphp

<x-layouts.storefront :title="'Order '.$order->order_number">
    <x-storefront.breadcrumbs :trail="[
        ['label' => 'My Account', 'url' => route('account.dashboard')],
        ['label' => 'My Orders', 'url' => route('account.orders.index')],
        ['label' => $order->order_number],
    ]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Order {{ $order->order_number }}</h1>
            <p>{{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container order-detail">
            @if (session('status'))
                <p class="flash-status" role="status">{{ session('status') }}</p>
            @endif

            <x-form.error-summary title="This order could not be cancelled" />

            <div class="order-main">
                <h2>Items</h2>

                <table class="account-table">
                    <thead>
                        <tr><th>Item</th><th>Qty</th><th>Price</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}<br><small>{{ $item->variant_name }}</small></td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ $item->unit_price_paise->format() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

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
                    {{ $order->area }}
                    @if ($order->landmark)
                        &middot; {{ $order->landmark }}
                    @endif
                    <br>{{ $order->pincode }}
                </p>

                @if ($order->special_instructions)
                    <p><b>Instructions:</b> {{ $order->special_instructions }}</p>
                @endif

                <h2>Progress</h2>
                <ol class="order-timeline">
                    @foreach ($timeline as $entry)
                        <li>
                            <b>{{ setting('orders.status_label.'.$entry->to_status->value, $entry->to_status->value) }}</b>
                            <small>{{ \App\Support\Dates::dateTime($entry->created_at) }}</small>
                            @if ($entry->note)
                                <p>{{ $entry->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            <aside class="order-summary">
                <h3>Payment summary</h3>

                <div class="summary-row"><span>Subtotal</span><span>{{ $order->subtotal_paise->format() }}</span></div>

                @if (! $order->discount_paise->isZero())
                    <div class="summary-row"><span>Discount</span><span>-{{ $order->discount_paise->format() }}</span></div>
                @endif

                <div class="summary-row"><span>Delivery</span><span>{{ $order->delivery_charge_paise->format() }}</span></div>

                @if (! $order->tax_paise->isZero())
                    <div class="summary-row"><span>Tax</span><span>{{ $order->tax_paise->format() }}</span></div>
                @endif

                <div class="summary-row summary-total"><span>Total</span><span>{{ $order->total_paise->format() }}</span></div>

                @if ($order->rejection_reason)
                    <p class="order-rejected">{{ $order->rejection_reason }}</p>
                @endif

                <form method="post" action="{{ route('account.orders.cancel', $order->order_number) }}">
                    @csrf
                    <button type="submit" class="link-button">Cancel this order</button>
                </form>
            </aside>
        </div>
    </section>
</x-layouts.storefront>
