{{--
 | Shop, category and search all render through this view - they differ only
 | in the heading and which ProductFilters field the controller filled in.
 |
 | The filter sidebar is a plain GET form, so every filtered result is a real
 | shareable URL and the result count, the sort and the pagination are always
 | the same query. It is replaced by the ShopFilters Livewire component for
 | live filtering without losing that.
 --}}
<x-layouts.storefront :title="$heading">
    <x-storefront.breadcrumbs :trail="$breadcrumbs" />

    <section class="shop-hero">
        <div class="container">
            <h1>{{ $heading }}</h1>
            @if ($intro)
                <p>{{ $intro }}</p>
            @endif
            <p class="delivery-badge">{{ setting('delivery.badge_text') }}</p>
        </div>
    </section>

    <div class="container shop-layout">
        <button type="button" class="filter-toggle" data-filter-toggle aria-expanded="false">
            Filter Products
        </button>

        <aside class="shop-sidebar" data-filter-sidebar>
            <form method="get" action="{{ url()->current() }}">
                {{-- Keeping the search term means filtering a search narrows it rather than discarding it. --}}
                @if (request('q'))
                    <input type="hidden" name="q" value="{{ request('q') }}">
                @endif

                <div class="filter-group">
                    <h4>Flower Category</h4>
                    <div class="filter-options">
                        @foreach ($filterCategories as $category)
                            <label>
                                <input type="radio" name="category_id" value="{{ $category->id }}"
                                    @checked((int) request('category_id') === $category->id)>
                                {{ $category->name }}
                                <span class="filter-count">({{ $category->products_count }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Flower Colour</h4>
                    <div class="filter-options">
                        @foreach ($filterColours as $colour)
                            <label>
                                <input type="checkbox" name="colour_ids[]" value="{{ $colour->id }}"
                                    @checked(in_array($colour->id, (array) request('colour_ids', [])))>
                                {{ $colour->name }}
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Availability</h4>
                    <div class="filter-options">
                        <label>
                            <input type="checkbox" name="available_only" value="1"
                                @checked(request()->boolean('available_only'))>
                            Available only
                        </label>
                    </div>
                </div>

                <button type="submit" class="primary-btn">APPLY FILTERS</button>
                <a href="{{ url()->current() }}" class="clear-filters">Clear all</a>
            </form>

            <div class="help-card">
                <b>{{ setting('shop.help_card_title') }}</b>
                <p>{{ setting('shop.help_card_text') }}</p>
            </div>
        </aside>

        <main class="shop-main">
            <div class="shop-toolbar">
                <span class="result-count">
                    Showing {{ $products->count() }} of {{ $products->total() }} products
                </span>

                <form method="get" action="{{ url()->current() }}" class="sort-form">
                    {{-- Carry the active filters so changing the sort does not reset them. --}}
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        @foreach (Arr::wrap($value) as $item)
                            <input type="hidden" name="{{ $key }}{{ is_array($value) ? '[]' : '' }}" value="{{ $item }}">
                        @endforeach
                    @endforeach

                    <label for="sort">Sort</label>
                    <select name="sort" id="sort" onchange="this.form.submit()">
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('sort') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit">Apply</button></noscript>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="empty-state">
                    <h3>{{ setting('shop.empty_state_title') }}</h3>
                    <p>{{ setting('shop.empty_state_text') }}</p>
                    <a href="{{ url()->current() }}" class="primary-btn">CLEAR FILTERS</a>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($products as $product)
                        <x-product.card :product="$product" />
                    @endforeach
                </div>

                {{ $products->withQueryString()->links() }}
            @endif
        </main>
    </div>
</x-layouts.storefront>
