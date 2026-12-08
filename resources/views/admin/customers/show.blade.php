<x-admin.layout :title="'Customer '.($customer->name ?: $customer->email)">
    <p class="sub"><a href="{{ route('admin.customers.index') }}">&larr; All customers</a></p>

    <h1>{{ $customer->name ?: 'No name yet' }}</h1>
    <p class="sub">
        <span class="mono">{{ $customer->email }}</span>
        @if ($customer->phone) &middot; <span class="mono">{{ $customer->phone }}</span> @endif
        &middot; joined {{ \App\Support\Dates::date($customer->created_at) }}
        &middot; last sign-in {{ \App\Support\Dates::dateTime($customer->last_login_at) ?? 'never' }}
        &middot; <span class="pill {{ $customer->is_active ? 'on' : 'off' }}">{{ $customer->is_active ? 'Active' : 'Disabled' }}</span>
    </p>

    @if (auth('admin')->user()?->can('customers.manage'))
        <form method="POST" action="{{ route('admin.customers.toggle', $customer) }}" style="margin-bottom:24px">
            @csrf
            @if ($customer->is_active)
                <button type="submit" class="no">Disable this account</button>
                <span class="sub">Signs them out everywhere and stops them signing in.</span>
            @else
                <button type="submit" class="go">Enable this account</button>
            @endif
        </form>
    @endif

    <h2>Orders ({{ $customer->orders_count }})</h2>
    @if ($customer->orders->isEmpty())
        <p class="sub">No orders yet.</p>
    @else
        <table style="margin-bottom:24px">
            <thead><tr><th>Order</th><th>Placed</th><th>Delivery</th><th>Status</th><th style="text-align:right">Total</th></tr></thead>
            <tbody>
            @foreach ($customer->orders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order->order_number) }}" class="mono">{{ $order->order_number }}</a></td>
                    <td>{{ \App\Support\Dates::dateTime($order->placed_at) }}</td>
                    <td>{{ \App\Support\Dates::date($order->delivery_date) }}</td>
                    <td>{{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}</td>
                    <td style="text-align:right">{{ $order->total_paise->format() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if ($customer->orders_count > $customer->orders->count())
            <p class="sub">Showing the latest {{ $customer->orders->count() }}. Search the orders list by recipient phone for the rest.</p>
        @endif
    @endif

    <h2>Saved addresses</h2>
    @forelse ($customer->addresses as $address)
        <p>
            <strong>{{ $address->label ?: 'Address' }}</strong>
            @if ($address->is_default) <span class="pill on">Default</span> @endif<br>
            {{ $address->recipient_name }}, <span class="mono">{{ $address->recipient_phone }}</span><br>
            <span class="sub">
                {{ $address->full_address }}, {{ $address->area }}, {{ $address->pincode }}
                @if ($address->landmark) &middot; near {{ $address->landmark }} @endif
            </span>
        </p>
    @empty
        <p class="sub">No saved addresses.</p>
    @endforelse
</x-admin.layout>
