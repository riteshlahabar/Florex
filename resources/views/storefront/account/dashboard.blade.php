<x-layouts.storefront title="My Account">
    <x-storefront.breadcrumbs :trail="[['label' => 'My Account']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Welcome{{ $customer->name ? ', '.$customer->name : '' }}</h1>
        </div>
    </section>

    <section class="section">
        <div class="container account-layout">
            <nav class="account-nav">
                <a href="{{ route('account.dashboard') }}" aria-current="page">Dashboard</a>
                <a href="{{ route('account.profile') }}">My Profile</a>
                <a href="{{ route('account.addresses') }}">Saved Addresses</a>
                <a href="{{ route('account.wishlist') }}">My Wishlist</a>
                <a href="{{ route('account.orders.index') }}">My Orders</a>

                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-button">Sign out</button>
                </form>
            </nav>

            <div class="account-main">
                <h2>Recent orders</h2>

                @if ($recentOrders->isEmpty())
                    <p>You have not placed an order yet.</p>
                    <a href="{{ route('shop') }}" class="primary-btn">SHOP FLOWERS</a>
                @else
                    <table class="account-table">
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Placed</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentOrders as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ \App\Support\Dates::date($order->created_at) }}</td>
                                    {{--
                                     | Customer-facing status wording is admin-managed, so the
                                     | client can reword it. awaiting_confirmation must never
                                     | read as confirmed - business rule 5.
                                     --}}
                                    <td>{{ setting('orders.status_label.'.$order->status->value, $order->status->value) }}</td>
                                    <td>{{ $order->total_paise->format() }}</td>
                                    <td>
                                        <a href="{{ route('account.orders.show', $order->order_number) }}">View</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <a href="{{ route('account.orders.index') }}">All orders</a>
                @endif
            </div>
        </div>
    </section>
</x-layouts.storefront>
