<x-layouts.storefront title="My Wishlist">
    <x-storefront.breadcrumbs :trail="[['label' => 'My Account', 'url' => route('account.dashboard')], ['label' => 'My Wishlist']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>My Wishlist</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if (session('status'))
                <p class="flash-status" role="status">{{ session('status') }}</p>
            @endif

            @if ($wishlist->isEmpty())
                <div class="empty-state">
                    <h3>Your wishlist is empty</h3>
                    <a href="{{ route('shop') }}" class="primary-btn">SHOP FLOWERS</a>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($wishlist as $entry)
                        <div class="wishlist-entry">
                            <x-product.card :product="$entry->product" />

                            <form method="post" action="{{ route('account.wishlist.destroy', $entry->product_id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-button">Remove</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                {{ $wishlist->links() }}
            @endif
        </div>
    </section>
</x-layouts.storefront>
