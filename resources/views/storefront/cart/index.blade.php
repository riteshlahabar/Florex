<x-layouts.storefront title="Shopping Cart">
    <x-storefront.breadcrumbs :trail="[['label' => 'Cart']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Shopping Cart</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            {{-- CartManager renders the same PATCH / DELETE forms, so it works without JS. --}}
            <livewire:storefront.cart-manager />
        </div>
    </section>
</x-layouts.storefront>
