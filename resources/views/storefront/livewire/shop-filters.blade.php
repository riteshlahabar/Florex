{{--
 | The shop filter sidebar (prototype .shop-sidebar). Livewire applies each
 | change by navigating to the filtered URL; without JS it is a GET form.
 --}}
<aside class="shop-sidebar" id="shopSidebar" data-filter-sidebar>
    <form method="get" action="{{ $action }}" wire:submit.prevent="applyPrices" novalidate>
        {{-- Keeping the search term means filtering a search narrows it rather than discarding it. --}}
        @foreach ($carry as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach

        <div class="filter-heading">
            <h3>Filter Products</h3>
            <a href="{{ $action }}" class="clear-filters" wire:click.prevent="clear">Clear all</a>
        </div>

        <div class="filter-group">
            <h4>Flower Category</h4>
            <div class="filter-options">
                @foreach ($categoryOptions as $category)
                    <label wire:key="category-{{ $category['id'] }}">
                        <input type="radio" name="category_id" value="{{ $category['id'] }}"
                            wire:model.live="categoryId" @checked($categoryId === $category['id'])>
                        {{ $category['name'] }} <small>({{ $category['count'] }})</small>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="filter-group">
            <h4>Flower Colour</h4>
            <div class="colour-options">
                @foreach ($colourOptions as $colour)
                    <label wire:key="colour-{{ $colour['id'] }}">
                        <input type="checkbox" name="colour_ids[]" value="{{ $colour['id'] }}"
                            wire:model.live="colourIds" @checked(in_array($colour['id'], $colourIds, true))>
                        <i class="swatch" @if ($colour['hex']) style="background: {{ $colour['hex'] }}" @endif></i>{{ $colour['name'] }}
                    </label>
                @endforeach
            </div>
        </div>

        @if ($pricesVisible)
            <div class="filter-group">
                <h4>Price (₹)</h4>
                <div class="price-filter">
                    <label class="sr-only" for="minPrice">Lowest price in rupees</label>
                    <input id="minPrice" name="min_price" inputmode="decimal" placeholder="Min" value="{{ $minPrice }}" wire:model="minPrice"
                        @error('minPrice') aria-invalid="true" aria-describedby="price-error" @enderror>
                    <span aria-hidden="true">&ndash;</span>
                    <label class="sr-only" for="maxPrice">Highest price in rupees</label>
                    <input id="maxPrice" name="max_price" inputmode="decimal" placeholder="Max" value="{{ $maxPrice }}" wire:model="maxPrice"
                        @error('maxPrice') aria-invalid="true" aria-describedby="price-error" @enderror>
                    <button type="submit">Go</button>
                </div>
                @if ($errors->hasAny(['minPrice', 'maxPrice']))
                    <small class="field-error" id="price-error" role="alert">{{ $errors->first('minPrice') ?: $errors->first('maxPrice') }}</small>
                @endif
            </div>
        @endif

        <div class="filter-group">
            <h4>Availability</h4>
            <div class="filter-options">
                <label>
                    <input type="checkbox" name="available_only" value="1" wire:model.live="availableOnly" @checked($availableOnly)>
                    Available only
                </label>
            </div>
            <p class="filter-note">{{ setting('shop.availability_note', 'Final stock and date availability are confirmed by FLOREX before order acceptance.') }}</p>
        </div>

        <noscript><button type="submit" class="primary-btn filter-apply">APPLY FILTERS</button></noscript>
    </form>

    <div class="sidebar-help">
        <span>✿</span>
        <b>{{ setting('shop.help_card_title') }}</b>
        <p>{{ setting('shop.help_card_text') }}</p>
        <a href="{{ route('contact') }}">Contact us &rarr;</a>
    </div>
</aside>
