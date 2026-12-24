@php
    $firstName = \Illuminate\Support\Str::of((string) $customer->name)->trim()->before(' ')->toString();
@endphp

<x-account.shell title="My Account" active="dashboard" :dashboard="true"
    intro="Your personal space to manage orders, addresses and favourite flowers.">
    <x-account.approval-notice :customer="$customer" />

    <div class="account-welcome">
        <div>
            <span class="welcome-kicker">YOUR FLOREX ACCOUNT</span>
            <h2>Welcome{{ $firstName !== '' ? ' back, '.$firstName : '' }} <span>✿</span></h2>
            <p>Find everything you need for your next thoughtful gesture, all in one place.</p>
            <a class="account-primary" href="{{ route('shop') }}">Explore flowers <span>&rarr;</span></a>
        </div>
        <div class="welcome-art">
            <div class="art-circle">✿</div>
            <small>MAKE EVERY MOMENT<br>FEEL SPECIAL</small>
        </div>
    </div>

    <div class="account-section-heading">
        <div><span class="section-eyebrow">AT A GLANCE</span><h3>Your account overview</h3></div>
        <a href="{{ route('account.orders.index') }}">View all orders &rarr;</a>
    </div>

    <div class="account-stats">
        <a class="account-stat" href="{{ route('account.orders.index') }}">
            <span class="stat-icon rose">▤</span>
            <div><strong>{{ sprintf('%02d', $overview['orders']) }}</strong><small>Total orders</small></div>
            <em>&rarr;</em>
        </a>
        <a class="account-stat" href="{{ route('account.orders.index') }}">
            <span class="stat-icon amber">◷</span>
            <div><strong>{{ sprintf('%02d', $overview['in_progress']) }}</strong><small>In progress</small></div>
            <em>&rarr;</em>
        </a>
        <a class="account-stat" href="{{ route('account.wishlist') }}">
            <span class="stat-icon blush">♡</span>
            <div><strong>{{ sprintf('%02d', $overview['wishlist']) }}</strong><small>Saved flowers</small></div>
            <em>&rarr;</em>
        </a>
    </div>

    <div class="account-section-heading recent-heading">
        <div><span class="section-eyebrow">YOUR SHOPPING ACTIVITY</span><h3>Recent orders</h3></div>
        <a href="{{ route('account.orders.index') }}">See order history &rarr;</a>
    </div>

    <div class="recent-orders">
        @forelse ($recentOrders as $order)
            @php
                $first = $order->items->first();
                $image = $first?->variant?->product?->images->first();
                $more = $order->items->count() - 1;
            @endphp
            <div class="recent-order">
                @if ($image)
                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $first->product_name }}">
                @endif
                <div class="order-info">
                    <strong>{{ $first?->product_name }}@if ($more > 0) + {{ $more }} more @endif</strong>
                    <span>Order {{ $order->order_number }} &middot; {{ $first?->variant_name }}</span>
                    <small>Placed on {{ \App\Support\Dates::date($order->placed_at ?? $order->created_at) }}</small>
                </div>
                <div class="order-total">
                    <strong>{{ $order->total_paise->format() }}</strong>
                    <x-account.status-pill :status="$order->status" :order="$order" base="order-status" />
                </div>
                <a class="order-arrow" href="{{ route('account.orders.show', $order->order_number) }}" aria-label="View order {{ $order->order_number }}">&rarr;</a>
            </div>
        @empty
            <div class="recent-order">
                <div class="order-info">
                    <strong>You have not placed an order yet.</strong>
                    <a href="{{ route('shop') }}">Shop flowers &rarr;</a>
                </div>
            </div>
        @endforelse
    </div>

    <div class="account-bottom-grid">
        <a href="{{ route('account.addresses') }}" class="account-feature">
            <span class="feature-icon">⌖</span>
            <div><strong>Delivery addresses</strong><p>Manage where your flowers arrive.</p><b>Manage addresses &rarr;</b></div>
        </a>
        <a href="{{ route('account.profile') }}" class="account-feature">
            <span class="feature-icon">♙</span>
            <div><strong>Personal information</strong><p>Keep your contact details up to date.</p><b>Edit your profile &rarr;</b></div>
        </a>
    </div>
</x-account.shell>
