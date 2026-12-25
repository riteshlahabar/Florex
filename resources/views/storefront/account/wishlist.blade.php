<x-account.shell title="My Wishlist" active="wishlist"
    intro="Your favourite flowers, saved together for your next special moment.">
    <section class="account-panel">
        <div class="account-panel-head">
            <h3>Saved flowers</h3>
            <span class="pill neutral">{{ $wishlist->total() }} {{ \Illuminate\Support\Str::plural('favourite', $wishlist->total()) }}</span>
        </div>

        @if ($wishlist->isEmpty())
            <div class="empty-account">
                <div class="symbol">♡</div>
                <h3>Your wishlist is empty</h3>
                <p>Save flowers you love and find them here later.</p>
                <a href="{{ route('shop') }}" class="account-btn">Shop flowers</a>
            </div>
        @else
            <div class="account-cards">
                @foreach ($wishlist as $entry)
                    @php
                        $product = $entry->product;
                        $image = $product?->images->first();
                    @endphp
                    <article class="wish-card">
                        @if ($image)
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $product->name }}">
                        @endif
                        <h4>{{ $product?->name }}</h4>
                        @if ($product)
                            <x-product.display-price :product="$product" />
                        @endif
                        @if (in_array($entry->product_id, $movable, true))
                            <form method="post" action="{{ route('account.wishlist.cart', $entry->product_id) }}" class="inline-form">
                                @csrf
                                <button type="submit" class="account-btn">Move to cart</button>
                            </form>
                            <a class="account-btn light" href="{{ route('product', $product->slug) }}">View product</a>
                        @else
                            <a class="account-btn" href="{{ route('product', $product?->slug) }}">View product</a>
                        @endif
                        <form method="post" action="{{ route('account.wishlist.destroy', $entry->product_id) }}" class="inline-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="account-btn light">Remove</button>
                        </form>
                    </article>
                @endforeach
            </div>

            {{ $wishlist->links() }}
        @endif
    </section>
</x-account.shell>
