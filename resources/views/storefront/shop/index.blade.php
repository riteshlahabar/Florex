{{--
 | Shop and category pages, in the prototype's pages/shop.html markup. The
 | prototype's category cards link to the shop filtered by category, so a
 | category page is this page with that chip active. Search has its own view
 | (shop/search.blade.php), matching pages/search.html.
 --}}
<x-layouts.storefront :title="$activeCategory?->meta_title ?: $heading" :share-image="$activeCategory?->image"
    :meta-description="$activeCategory?->meta_description ?: ($intro ? \Illuminate\Support\Str::limit($intro, 160) : null)">
    @if ($activeCategory)
        <x-storefront.json-ld :data="\App\Support\Seo\JsonLd::breadcrumbs([
            ['Shop', route('shop')],
            [$activeCategory->name, route('category', $activeCategory->slug)],
        ])" />
    @endif

    <section class="shop-hero">
        <div class="container">
            <div class="breadcrumbs">
                <a href="{{ route('home') }}">Home</a><span>&rsaquo;</span>
                @if ($activeCategory)
                    <a href="{{ route('shop') }}">Shop</a><span>&rsaquo;</span>
                @endif
                <b>{{ $heading }}</b>
            </div>
            <div class="shop-hero-inner">
                <div>
                    <span class="shop-eyebrow">THE FLOREX COLLECTION</span>
                    <h1>{{ setting('shop.hero_title', 'Flowers for every') }}<br><em>{{ setting('shop.hero_title_emphasis', 'beautiful moment.') }}</em></h1>
                    <p>{{ $intro ?: setting('shop.hero_text', 'Explore fresh flower varieties, thoughtfully arranged bouquets and traditional garlands. Choose your favourites and plan your delivery in advance.') }}</p>
                </div>
                <div class="shop-hero-image">
                    <img src="{{ $activeCategory?->image ? asset($activeCategory->image) : asset('images/florex/mixed-celebration-bouquet.webp') }}"
                        alt="{{ $activeCategory?->name ?? 'FLOREX flower bouquet' }}">
                </div>
            </div>
        </div>
    </section>

    <section class="shop-categories">
        <div class="container">
            <nav class="shop-category-list" aria-label="Flower categories">
                <a @class(['category-chip', 'active' => $activeCategory === null]) href="{{ route('shop') }}"><span>✿</span>All Flowers</a>
                @foreach ($filterCategories as $category)
                    <a @class(['category-chip', 'active' => $activeCategory?->id === $category->id])
                        href="{{ route('category', $category->slug) }}"><span>❀</span>{{ $category->name }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    <section class="shop-main">
        <div class="container">
            <div class="shop-title-row">
                <div>
                    <span class="shop-eyebrow">FIND YOUR PERFECT BLOOMS</span>
                    <h2>{{ $heading }}</h2>
                    <p>Discover the FLOREX collection, selected for every occasion.</p>
                </div>
                <div class="shop-service-note">
                    <span>⌖</span>
                    <div><b>Nashik delivery</b><small>{{ setting('delivery.badge_text') }}</small></div>
                </div>
            </div>

            <div class="shop-toolbar">
                <div class="result-count">Showing {{ $products->count() }} of {{ $products->total() }} products</div>
                <div class="toolbar-controls">
                    <form method="get" action="{{ route('search') }}" class="shop-search" role="search">
                        <span aria-hidden="true">⌕</span>
                        <label class="sr-only" for="productSearch">Search flowers</label>
                        <input id="productSearch" name="q" type="search" placeholder="Search by name, type or colour...">
                    </form>

                    <form method="get" action="{{ url()->current() }}" class="sort-control">
                        {{-- Carry the active filters so changing the sort does not reset them. --}}
                        @foreach (request()->except(['sort', 'page']) as $key => $value)
                            @foreach (Arr::wrap($value) as $item)
                                <input type="hidden" name="{{ $key }}{{ is_array($value) ? '[]' : '' }}" value="{{ $item }}">
                            @endforeach
                        @endforeach
                        <label for="sort">Sort by</label>
                        <select name="sort" id="sort" onchange="this.form.submit()">
                            @foreach ($sortOptions as $value => $label)
                                <option value="{{ $value }}" @selected($currentSort === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit">Apply</button></noscript>
                    </form>

                    <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false">☷ Filters</button>
                </div>
            </div>

            <div class="shop-layout">
                <livewire:storefront.shop-filters :categories="$filterCategories" :colours="$filterColours" />

                <div class="shop-results">
                    @if ($products->isEmpty())
                        <div class="empty-state">
                            <span>✿</span>
                            <h3>{{ setting('shop.empty_state_title') }}</h3>
                            <p>{{ setting('shop.empty_state_text') }}</p>
                            <a href="{{ url()->current() }}" class="primary-btn">CLEAR FILTERS</a>
                        </div>
                    @else
                        <div class="shop-product-grid">
                            @foreach ($products as $product)
                                <x-product.card :product="$product" />
                            @endforeach
                        </div>

                        <div class="load-more-wrap">{{ $products->withQueryString()->links() }}</div>
                    @endif
                </div>
            </div>

            @if (filled($activeCategory?->seo_text) && $products->currentPage() === 1)
                <div class="category-seo-text">{{ $activeCategory->seo_text }}</div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
