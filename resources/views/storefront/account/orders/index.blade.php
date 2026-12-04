<x-layouts.storefront title="My Orders">
    <x-storefront.breadcrumbs :trail="[['label' => 'My Account', 'url' => route('account.dashboard')], ['label' => 'My Orders']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>My Orders</h1>
        </div>
    </section>

    <section class="section">
        <div class="container account-layout">
            <div class="account-main">
                @if ($orders->isEmpty())
                    <div class="empty-state">
                        <h3>No orders yet</h3>
                        <a href="{{ route('shop') }}" class="primary-btn">SHOP FLOWERS</a>
                    </div>
                @else
                    <table class="account-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Placed</th>
                                <th>Delivery</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ \App\Support\Dates::date($order->placed_at ?? $order->created_at) }}</td>
                                    <td>{{ \App\Support\Dates::date($order->delivery_date) }}</td>
                                    {{--
                                     | Status wording is admin-managed so the client can
                                     | reword it. awaiting_confirmation must never read as
                                     | confirmed - business rule 5.
                                     --}}
                                    <td>{{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}</td>
                                    <td>{{ $order->total_paise->format() }}</td>
                                    <td>
                                        <a href="{{ route('account.orders.show', $order->order_number) }}">Track</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    {{ $orders->links() }}
                @endif
            </div>
        </div>
    </section>
</x-layouts.storefront>
