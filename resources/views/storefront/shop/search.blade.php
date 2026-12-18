{{--
 | Search, in the prototype's pages/search.html markup: flow hero, the large
 | search bar, quick category chips and the results grid. A plain GET form,
 | so every search is a shareable URL.
 --}}
<x-layouts.storefront :title="$heading">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Find Your Flowers</div>
            <h1>Find Your Flowers</h1>
            <p>Search the FLOREX collection by flower, colour or occasion.</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            <div class="flow-card">
                <form method="get" action="{{ route('search') }}" class="search-bar-large" role="search">
                    <label class="sr-only" for="searchPageInput">Search flowers</label>
                    <input id="searchPageInput" name="q" value="{{ $term }}" placeholder="Try roses, pink bouquet, lilies...">
                    <button class="flow-btn flush" type="submit">SEARCH</button>
                </form>

                <div class="search-chips">
                    @php $categoryLabels = \Florex\Catalog\Data\CategoryLabels::for($filterCategories); @endphp
                @foreach ($filterCategories as $category)
                        <a class="category-chip" href="{{ route('category', $category->slug) }}">{{ $categoryLabels[$category->id] }}</a>
                    @endforeach
                </div>

                <p class="search-result-text">
                    @if ($term === '')
                        Showing the FLOREX collection. Select a product to view its details.
                    @else
                        {{ $heading }} &middot; {{ $products->total() }} {{ \Illuminate\Support\Str::plural('flower', $products->total()) }} found
                    @endif
                </p>

                @if ($products->isEmpty())
                    <div class="search-empty">
                        <h3>{{ setting('shop.empty_state_title') }}</h3>
                        <p>{{ setting('shop.empty_state_text') }}</p>
                    </div>
                @else
                    <div class="search-results-grid">
                        @foreach ($products as $product)
                            @php
                                $image = $product->images->first();
                                $display = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->handle($product);
                            @endphp
                            <a class="search-product" href="{{ route('product', $product->slug) }}">
                                @if ($image)
                                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?? $product->name }}" loading="lazy">
                                @endif
                                <div>
                                    <b>{{ $product->name }}</b>
                                    <small>{{ $product->category?->name }}</small>
                                    <strong>{{ $display?->price->format() ?? 'Currently unavailable' }}</strong>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{ $products->withQueryString()->links() }}
                @endif
            </div>
        </div>
    </section>
</x-layouts.storefront>
