{{-- The prototype's pages/cart.html: flow hero, then the cart card and totals card. --}}
<x-layouts.storefront title="Shopping Cart">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Your Shopping Cart</div>
            <h1>Your Shopping Cart</h1>
            <p>Your favourite flowers are gathered here. Review your selection before choosing a delivery date.</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            {{-- CartManager renders the same PATCH / DELETE forms, so it works without JS. --}}
            <livewire:storefront.cart-manager />
        </div>
    </section>
</x-layouts.storefront>
