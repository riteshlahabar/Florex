<x-admin.layout :title="'Order '.$order->order_number">
    <p class="sub"><a href="{{ route('admin.orders.index') }}">&larr; All orders</a></p>

    <h1>{{ $order->order_number }}</h1>
    <p class="sub">
        {{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}
        &middot; placed {{ \App\Support\Dates::dateTime($order->placed_at) }}
        &middot; {{ $order->total_paise->format() }}
    </p>

    @if ($order->rejection_reason)
        {{-- The customer was told this, so staff must be able to see it. --}}
        <p class="errors">Turned down: {{ $order->rejection_reason }}</p>
    @endif

    <table style="margin-bottom:24px">
        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Line</th></tr></thead>
        <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }} <span class="sub">{{ $item->variant_name }}</span></td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $item->unit_price_paise->format() }}</td>
                <td>{{ $item->line_total_paise->format() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table style="margin-bottom:24px">
        <thead><tr><th>Delivery</th><th>Recipient</th><th>Charges</th></tr></thead>
        <tbody>
            <tr>
                <td>
                    {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                    <span class="sub">{{ $order->slot?->label }}</span>
                </td>
                <td>
                    {{ $order->recipient_name }}<br>
                    <span class="sub">
                        {{ $order->recipient_phone }}<br>
                        {{ $order->full_address }}<br>
                        {{ $order->area }}, {{ $order->pincode }}
                        @if ($order->landmark)<br>Near {{ $order->landmark }}@endif
                    </span>
                    @if ($order->special_instructions)
                        <br><strong>{{ $order->special_instructions }}</strong>
                    @endif
                </td>
                <td>
                    <span class="sub">Subtotal</span> {{ $order->subtotal_paise->format() }}<br>
                    <span class="sub">Discount</span> {{ $order->discount_paise->format() }}<br>
                    <span class="sub">Delivery</span> {{ $order->delivery_charge_paise->format() }}<br>
                    <strong>{{ $order->total_paise->format() }}</strong>
                </td>
            </tr>
        </tbody>
    </table>

    @if ($nextStatuses !== [])
        <h2 style="font-size:16px">Fulfilment</h2>
        {{--
            Only the moves that are legal from the current status, so the screen
            cannot offer a button the domain will refuse. One form per step,
            because a select plus a submit would let a stale page post a move
            that was legal when it rendered.
        --}}
        @foreach ($nextStatuses as $next)
            <form method="POST" action="{{ route('admin.orders.advance', $order->order_number) }}" class="inline">
                @csrf
                <input type="hidden" name="to" value="{{ $next->value }}">
                <button type="submit" class="go">
                    Mark {{ setting('orders.status_label.'.$next->value, $next->value) }}
                </button>
            </form>
        @endforeach
    @endif

    <h2 style="font-size:16px;margin-top:28px">History</h2>
    <table>
        <thead><tr><th>When</th><th>Became</th><th>Note</th></tr></thead>
        <tbody>
        @foreach ($order->statusHistory->sortBy('id') as $entry)
            <tr>
                <td>{{ \App\Support\Dates::dateTime($entry->created_at) }}</td>
                <td>{{ setting('orders.status_label.'.$entry->to_status->value, $entry->to_status->value) }}</td>
                <td>{{ $entry->note }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</x-admin.layout>
