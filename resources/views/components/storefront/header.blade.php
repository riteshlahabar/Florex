{{--
 | Logo, search and the wishlist / cart / account actions.
 |
 | The cart count is passed in rather than counted here. Until the cart badge
 | is driven by its Livewire component it simply renders what it is given.
 --}}
@props(['cartCount' => 0])

<div class="header-top">
    <div class="container header-row">
        <a class="logo" href="{{ route('home') }}">
            <img
                src="{{ asset(setting('brand.logo')) }}"
                alt="{{ setting('brand.name') }} - {{ setting('brand.tagline') }}"
            >
        </a>

        <x-storefront.search />

        <div class="header-actions">
            <a class="head-action" href="{{ route('account.wishlist') }}">
                <span class="ico">&#9825;</span>Wishlist
            </a>
            <a class="head-action" href="{{ route('cart') }}">
                <span class="ico">&#9831;</span>Cart
                <span class="count">{{ $cartCount }}</span>
            </a>
            <a class="head-action" href="{{ auth()->check() ? route('account.dashboard') : route('login') }}">
                <span class="ico">&#9689;</span>Account
            </a>
        </div>
    </div>
</div>
