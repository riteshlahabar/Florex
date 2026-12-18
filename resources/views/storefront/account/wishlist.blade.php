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
                        $variant = $product?->variants->firstWhere('is_default', true) ?? $product?->variants->first();
                        $image = $product?->images->first();
                    @endphp
                    <article class="wish-card">
                        @if ($image)
                            <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?: $product->name }}">
                        @endif
                        <h4>{{ $product?->name }}</h4>
                        @if ($variant)
                            <p>
                                {{ $variant->price_paise->format() }} <span class="price-unit">/ {{ \Florex\Catalog\Enums\VariantUnit::of($variant->unit)->label() }}</span>
                                @if ($variant->mrp_paise && $variant->mrp_paise->paise > $variant->price_paise->paise)
                                    <del style="color:#aa9ba3;font-weight:400">{{ $variant->mrp_paise->format() }}</del>
                                @endif
                            </p>
                        @endif
                        <a class="account-btn" href="{{ route('product', $product?->slug) }}">View product</a>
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
