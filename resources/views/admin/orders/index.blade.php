<x-admin.layout title="Orders">
    <h1>Orders</h1>
    <p class="sub">
        Every order, whatever state it is in. The
        <a href="{{ route('admin.orders.queue') }}">confirmation queue</a> is the narrow
        view of what needs a decision now &mdash; this is where you look one up.
    </p>

    {{-- A GET form: the filter belongs in the URL so a filtered list can be
         bookmarked, shared and reloaded. --}}
    <form method="GET" action="{{ route('admin.orders.index') }}" style="margin-bottom:18px">
        <label class="sub" for="q">Order number, phone or recipient</label>
        <input id="q" name="q" value="{{ $search }}" style="max-width:320px">

        <label class="sub" for="status">Status</label>
        <select id="status" name="status" style="font:inherit;padding:7px 9px;border:1px solid var(--line)">
            <option value="">Any status</option>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}" @selected($status === $option)>
                    {{ setting('orders.status_label.'.$option->value, $option->value) }}
                </option>
            @endforeach
        </select>

        <button type="submit" style="margin-top:8px">Search</button>
        @if ($search !== '' || $status !== null)
            <a href="{{ route('admin.orders.index') }}" style="margin-left:8px">Clear</a>
        @endif
    </form>

    <table>
        <thead>
            <tr>
                <th>Order</th>
                <th>Placed</th>
                <th>Delivery</th>
                <th>Recipient</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($orders as $order)
            <tr>
                <td>
                    <a href="{{ route('admin.orders.show', $order->order_number) }}">
                        <strong>{{ $order->order_number }}</strong>
                    </a>
                </td>
                <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                <td>
                    {{ \App\Support\Dates::date($order->delivery_date) }}<br>
                    <span class="sub">{{ $order->slot?->label }}</span>
                </td>
                <td>
                    {{ $order->recipient_name }}<br>
                    <span class="sub">{{ $order->recipient_phone }}</span>
                </td>
                <td>{{ $order->total_paise->format() }}</td>
                <td>{{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    @if ($search !== '' || $status !== null)
                        No orders match that search.
                    @else
                        No orders yet.
                    @endif
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div style="margin-top:16px">{{ $orders->links() }}</div>
</x-admin.layout>
