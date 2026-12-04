{{--
 | The headline price for a product.
 |
 | Which variant that is, and what discount it carries, is decided by
 | Catalog\Actions\GetDisplayPriceAction - the single definition of the rule,
 | shared with the API's product Resources. The storefront deliberately holds
 | no copy of it: this view and the API previously had two implementations
 | that agreed, which is the state nobody re-checks and that rots the first
 | time one side changes.
 |
 | The Action works off eager-loaded variants and issues no query, so a grid
 | of cards costs nothing extra. Resolving it here rather than in each of the
 | callers keeps one call site for the whole storefront.
 |
 | Null means no active variant: the product still appears, with no price,
 | matching the API's `price: null, is_available: false`. A missing price must
 | never render as free.
 --}}
@props(['product'])

@php($display = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->handle($product))

@if ($display === null)
    <p class="product-unavailable">Currently unavailable</p>
@else
    <x-product.price
        :paise="$display->price"
        :mrp-paise="$display->mrp"
        :discount-percent="$display->discountPercent"
        {{ $attributes }}
    />
@endif
