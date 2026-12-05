{{--
 | The account area, in the FLOREX.zip prototype's markup (pages/profile.html
 | and friends): inner hero with crumb, then `.account-area` with the sidebar
 | and the page body. Styles come from resources/css/storefront/account.css
 | and dashboard.css, ported from the prototype's inline <style> blocks and
 | scoped by the body class set here.
 |
 | The customer comes from the session, never from a controller variable, so
 | no page can render someone else's name in the sidebar.
 --}}
@props([
    'title',
    'intro' => null,
    'active' => null,
    'dashboard' => false,
    'errorTitle' => null,
])

@php
    $customer = auth()->user();
    $displayName = $customer?->name ?: $customer?->phone;
    $initials = collect(preg_split('/\s+/', trim((string) $customer?->name)) ?: [])
        ->filter()->take(2)->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: '✿';
    $links = [
        'dashboard' => ['account.dashboard', '⌂', 'Dashboard'],
        'orders' => ['account.orders.index', '▤', 'My Orders'],
        'wishlist' => ['account.wishlist', '♡', 'My Wishlist'],
        'addresses' => ['account.addresses', '⌖', 'Saved Addresses'],
        'profile' => ['account.profile', '♙', 'Account Details'],
    ];
@endphp

<x-layouts.storefront :title="$title" :body-class="$dashboard ? 'account-dashboard' : 'account-page'">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp;
                @if ($dashboard)
                    My Account
                @else
                    <a href="{{ route('account.dashboard') }}">My Account</a> &nbsp;&rsaquo;&nbsp; {{ $title }}
                @endif
            </div>
            <h1>{{ $dashboard ? 'My Account' : $title }}</h1>
            @if ($intro)<p>{{ $intro }}</p>@endif
        </div>
    </section>

    <section class="account-area">
        <div class="container account-layout">
            <aside class="account-sidebar">
                <div class="account-user">
                    <div class="account-avatar">{{ $initials }}</div>
                    <div><strong>{{ $displayName }}</strong><span>{{ $customer?->phone }}</span></div>
                </div>

                <nav class="account-nav" aria-label="Account navigation">
                    @foreach ($links as $key => [$route, $icon, $label])
                        <a @class(['selected' => $active === $key]) href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif>
                            <span>{{ $icon }}</span> {{ $label }}
                        </a>
                    @endforeach
                    <a href="{{ route('contact') }}"><span>✉</span> Help &amp; Support</a>
                    {{-- Signing out is a POST; the prototype's link becomes a button styled the same. --}}
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="logout"><span>↪</span> Sign Out</button>
                    </form>
                </nav>

                <div class="sidebar-help">
                    <b>Need a hand?</b>
                    <p>{{ setting('contact.help_text', 'Our team is happy to help with your flower orders.') }}</p>
                    <a href="{{ route('contact') }}">Contact FLOREX &rarr;</a>
                </div>
            </aside>

            @if ($dashboard)
                <div class="account-content">
                    {{ $slot }}
                </div>
            @else
                <div class="account-main">
                    <div class="account-page-head">
                        <small>YOUR FLOREX ACCOUNT</small>
                        <h2>{{ $title }}</h2>
                        @if ($intro)<p>{{ $intro }}</p>@endif
                    </div>

                    @if ($errorTitle)
                        <x-form.error-summary :title="$errorTitle" />
                    @else
                        <x-form.error-summary />
                    @endif

                    {{ $slot }}
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
