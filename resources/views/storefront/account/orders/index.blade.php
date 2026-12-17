<x-account.shell title="My Orders" active="orders"
    intro="Track your flower orders, payment status and scheduled deliveries.">
    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Order history</h3>
            <span class="pill neutral">{{ $orders->total() }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}</span>
        </div>

        @if ($orders->isEmpty())
            <div class="empty-account">
                <div class="symbol">✿</div>
                <h3>No orders yet</h3>
                <p>Your flower orders will appear here once you place one.</p>
                <a href="{{ route('shop') }}" class="account-btn">Shop flowers</a>
            </div>
        @else
            <div class="table-scroll">
                <table class="account-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Placed on</th>
                            <th>Delivery</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><b>{{ $order->order_number }}</b></td>
                                <td>{{ \App\Support\Dates::date($order->placed_at ?? $order->created_at) }}</td>
                                <td>{{ \App\Support\Dates::date($order->delivery_date) }}</td>
                                <td>{{ $order->total_paise->format() }}</td>
                                <td><x-account.status-pill :status="$order->status" :order="$order" /></td>
                                <td>
                                    <a class="account-link" href="{{ route('account.orders.show', $order->order_number) }}">Track &rarr;</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $orders->links() }}
        @endif
    </section>

    <section class="account-panel">
        <h3>Order support</h3>
        <p class="account-panel-text">Need help with a delivery or payment? Our team can assist with order-related questions.</p>
        <a class="account-btn light" href="{{ route('contact') }}">Contact customer support</a>
    </section>
</x-account.shell>
