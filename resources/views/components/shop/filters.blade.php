{{--
 | The shop filter sidebar (prototype .shop-sidebar). A plain GET form, so
 | every filtered result is a real shareable URL and the result count, the
 | sort and the pagination are always the same query.
 --}}
@props(['categories', 'colours'])

<aside class="shop-sidebar" id="shopSidebar" data-filter-sidebar>
    <form method="get" action="{{ url()->current() }}">
        {{-- Keeping the search term means filtering a search narrows it rather than discarding it. --}}
        @if (request('q'))
            <input type="hidden" name="q" value="{{ request('q') }}">
        @endif
        @if (request('sort'))
            <input type="hidden" name="sort" value="{{ request('sort') }}">
        @endif

        <div class="filter-heading">
            <h3>Filter Products</h3>
            <a href="{{ url()->current() }}" class="clear-filters">Clear all</a>
        </div>

        <div class="filter-group">
            <h4>Flower Category</h4>
            <div class="filter-options">
                @foreach ($categories as $category)
                    <label>
                        <input type="radio" name="category_id" value="{{ $category->id }}"
                            @checked((int) request('category_id') === $category->id)>
                        {{ $category->name }} <small>({{ $category->products_count }})</small>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="filter-group">
            <h4>Flower Colour</h4>
            <div class="colour-options">
                @foreach ($colours as $colour)
                    <label>
                        <input type="checkbox" name="colour_ids[]" value="{{ $colour->id }}"
                            @checked(in_array($colour->id, (array) request('colour_ids', [])))>
                        <i class="swatch" @if ($colour->hex) style="background: {{ $colour->hex }}" @endif></i>{{ $colour->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="filter-group">
            <h4>Availability</h4>
            <div class="filter-options">
                <label>
                    <input type="checkbox" name="available_only" value="1" @checked(request()->boolean('available_only'))>
                    Available only
                </label>
            </div>
            <p class="filter-note">{{ setting('shop.availability_note', 'Final stock and date availability are confirmed by FLOREX before order acceptance.') }}</p>
        </div>

        <button type="submit" class="primary-btn filter-apply">APPLY FILTERS</button>
    </form>

    <div class="sidebar-help">
        <span>✿</span>
        <b>{{ setting('shop.help_card_title') }}</b>
        <p>{{ setting('shop.help_card_text') }}</p>
        <a href="{{ route('contact') }}">Contact us &rarr;</a>
    </div>
</aside>
