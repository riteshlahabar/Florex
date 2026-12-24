{{--
 | The headline price for a product. Rendered by the class component
 | Florex\Catalog\View\Components\DisplayPrice, which resolves `$display` through
 | Catalog\Actions\GetDisplayPriceAction - the single definition of the rule,
 | shared with the API's product Resources. The storefront deliberately holds
 | no copy of it: this view and the API previously had two implementations
 | that agreed, which is the state nobody re-checks and that rots the first
 | time one side changes.
 |
 | The Action works off eager-loaded variants and issues no query, so a grid
 | of cards costs nothing extra.
 |
 | Null means no active variant: the product still appears, with no price,
 | matching the API's `price: null, is_available: false`. A missing price must
 | never render as free. Only an approved customer is shown a price.
 --}}
@if ($display === null)
    <p class="product-unavailable">Currently unavailable</p>
@elseif (! $pricesVisible)
    <p class="price-closed">{{ auth()->check() ? 'Price shown after approval' : 'Sign in to see price' }}</p>
@else
    <x-product.price
        :paise="$display->price"
        :mrp-paise="$display->mrp"
        :discount-percent="$display->discountPercent"
        :unit="$display->variant->unit"
        {{ $attributes }}
    />
@endif
