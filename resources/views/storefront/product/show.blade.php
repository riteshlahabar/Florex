{{-- The prototype's pages/product-details.html, with every value from the catalogue. --}}
@php
    use App\Support\Seo\JsonLd;
    use Florex\Catalog\Enums\VariantUnit;
    use Florex\Catalog\Support\ProductSchema;
    use Florex\Catalog\Support\QuantityRule;

    $images = $product->images;
    $activeVariants = $product->variants->where('is_active', true);
    $anyInStock = $activeVariants->contains(fn ($v): bool => $v->isInStock());
    // The option ticked on load: old input after a refused add, else the one kept
    // across a PIN check (?variant=, in stock only), else the quoted one. The
    // gallery, price and SKU open on it.
    $keptVariant = $activeVariants->first(fn ($v): bool => $v->id === (int) request()->query('variant') && $v->isInStock());
    $chosenVariant = $activeVariants->firstWhere('id', (int) old('variant_id', $keptVariant?->id ?? $displayVariant?->id)) ?? $displayVariant;
    $quantityRule = QuantityRule::of($chosenVariant);
@endphp

<x-layouts.storefront :title="$product->meta_title ?? $product->name" :meta-description="ProductSchema::description($product)"
    :share-image="$images->first()?->path" share-type="product" :events="[$analyticsEvent]">
    <x-storefront.json-ld :data="ProductSchema::for($product)" />
    <x-storefront.json-ld :data="JsonLd::breadcrumbs([
        [$product->category->name, route('category', $product->category->slug)],
        [$product->name, route('product', $product->slug)],
    ])" />

    <section class="inner-hero">
        <div class="container">
            {{--
             | A list, not a label-keyed map: a product named the same as its
             | category ("Roses" in Roses) would collapse to one crumb.
             --}}
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp;
                <a href="{{ route('category', $product->category->slug) }}">{{ $product->category->name }}</a> &nbsp;&rsaquo;&nbsp;
                {{ $product->name }}
            </div>
            <h1>Product Details</h1>
            <p>Explore product photographs, flower information and availability before planning your order.</p>
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            <div class="product-detail">
                <x-product.gallery :product="$product" :variant="$chosenVariant" />

                <div class="detail-info">
                    <span class="tag">{{ mb_strtoupper($product->category->name) }}</span>
                    <h1>{{ $product->name }}</h1>

                    @if ($product->rating_count > 0)
                        <div class="rating-line">
                            {{ str_repeat('★', (int) round((float) $product->rating_avg)) }} &nbsp;
                            <b>{{ number_format((float) $product->rating_avg, 1) }}</b> &nbsp;|&nbsp;
                            {{ $product->rating_count }} {{ \Illuminate\Support\Str::plural('rating', $product->rating_count) }}
                        </div>
                    @endif

                    @if (filled($product->short_description))
                        <p class="product-summary">{{ $product->short_description }}</p>
                    @endif
                    <x-product.labels :product="$product" />
                    <x-product.facts :product="$product" />

                    {{-- Same variant the shop grid quoted, so the price does not change on arrival. --}}
                    @if ($canBuy || $displayVariant === null)
                        <div data-variant-price>
                            <x-product.display-price :product="$product" class="price-display" />
                        </div>
                    @else
                        <x-product.price-closed :customer="$customer" />
                    @endif

                    {{-- Each option's headline, rendered here so the script only swaps markup and does no price maths. --}}
                    @foreach ($variantPrices as $variantId => $variantPrice)
                        <template data-price-for="{{ $variantId }}">
                            <x-product.price :paise="$variantPrice->price" :mrp-paise="$variantPrice->mrp"
                                :discount-percent="$variantPrice->discountPercent" :unit="$variantPrice->variant->unit" class="price-display" />
                        </template>
                    @endforeach
                    @foreach ($activeVariants as $variant)
                        <template data-sku-for="{{ $variant->id }}">{{ $variant->sku }}</template>
                        @php $rule = QuantityRule::of($variant); @endphp
                        <template data-quantity-for="{{ $variant->id }}" data-min="{{ $rule->min }}" data-step="{{ $rule->step }}" data-max="{{ $rule->max() }}"><x-product.quantity-note :variant="$variant" /></template>
                    @endforeach

                    {{--
                     | Add to cart. The variant choice lives inside this form
                     | because choosing a variant *is* choosing a price. The
                     | pre-selected option is GetDisplayVariantAction's
                     | variant - the one the headline price quotes - so the price
                     | read is the price in the cart if nothing changes. Its
                     | submit button sits in the buy-actions row further down
                     | and joins the form through the `form` attribute, which
                     | keeps the prototype's layout without JS.
                     |
                     | No active variant means no price and nothing to add, so
                     | the form is not rendered - display-price above already
                     | says "Currently unavailable".
                     --}}
                    @if ($displayVariant !== null && ! $anyInStock)
                        <p class="stock-badge out" role="status">Out of Stock</p>
                    @endif
                    <x-product.low-stock :item="$product" class="stock-badge low" />
                    @if ($displayVariant !== null && $canBuy)
                        <form method="post" action="{{ route('cart.store') }}" class="add-to-cart" id="add-to-cart">
                            @csrf
                            <x-form.error-summary title="Please check your selection" />

                            @if ($activeVariants->count() > 1)
                                <fieldset class="variant-fieldset">
                                    <legend class="variant-label">Choose an option</legend>
                                    <div class="variant-options">
                                        @foreach ($activeVariants as $variant)
                                            <label class="variant-card">
                                                <input type="radio" name="variant_id" value="{{ $variant->id }}" @disabled(! $variant->isInStock())
                                                    @checked($chosenVariant?->id === $variant->id)>
                                                @if ($photo = $variant->images->first()?->path ?? $images->first()?->path)
                                                    <img src="{{ asset($photo) }}" alt="">
                                                @endif
                                                <span>{{ $variant->name }}</span>
                                                <b>{{ $variant->price_paise->format() }} <small class="price-unit">/ {{ VariantUnit::of($variant->unit)->label() }}</small></b>
                                                @unless ($variant->isInStock())<small class="stock-badge out">Out of stock</small>@endunless
                                                <x-product.low-stock :item="$variant" class="stock-badge low" />
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @else
                                <input type="hidden" name="variant_id" value="{{ $displayVariant->id }}">
                            @endif

                            <x-form.input name="quantity" label="Quantity" type="number" :value="$quantityRule->min"
                                :min="$quantityRule->min" :max="$quantityRule->max()" :step="$quantityRule->step" inputmode="numeric" wrap="quantity-field" />
                            <div data-quantity-note><x-product.quantity-note :variant="$chosenVariant" /></div>
                        </form>
                    @endif

                    {{-- Business rule 2: only admin-configured Nashik PIN codes are serviceable. --}}
                    <div class="delivery-picker">
                        <b>⌖ &nbsp; Check delivery availability</b>
                        <form method="get" action="{{ route('product', $product->slug) }}">
                            {{-- The ticked option, so the page reloads on the same variant. --}}
                            <input type="hidden" name="variant" value="{{ $chosenVariant?->id }}" data-variant-keep>
                            <label class="sr-only" for="pincode">Delivery PIN code</label>
                            <div class="delivery-input">
                                <input id="pincode" name="pincode" value="{{ request('pincode') }}"
                                    inputmode="numeric" maxlength="6" placeholder="Enter Nashik PIN code">
                                <button type="submit">CHECK</button>
                            </div>
                        </form>
                        <small>{{ setting('delivery.pin_check_help') }}</small>

                        @if ($serviceability)
                            @if ($serviceability->isServiceable)
                                <p class="pin-result pin-ok">
                                    Delivery available in {{ $serviceability->areaName }} ({{ $serviceability->pincode }}).
                                    Delivery charge {{ $serviceability->deliveryCharge->format() }}.
                                </p>
                            @else
                                <p class="pin-result pin-no">We do not currently deliver to {{ $serviceability->pincode }}.</p>
                            @endif
                        @endif
                    </div>

                    @if (filled($product->contains) || $product->description || $product->care_instructions)
                        <div class="product-information">
                            @if (filled($product->contains))
                                <details open>
                                    <summary>Product contains</summary>
                                    <ul>
                                        @foreach ($product->contains as $item)
                                            <li>{{ $item }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                            @if ($product->description)
                                <details @if (blank($product->contains)) open @endif>
                                    <summary>Description</summary>
                                    <p class="product-description">{{ $product->description }}</p>
                                </details>
                            @endif
                            @if ($product->care_instructions)
                                <details>
                                    <summary>Flower care</summary>
                                    <p>{{ $product->care_instructions }}</p>
                                </details>
                            @endif
                        </div>
                    @endif

                    @if ($chosenVariant?->sku)
                        <div class="sku-line">SKU Number: <b data-variant-sku>{{ $chosenVariant->sku }}</b></div>
                    @endif

                    <p class="delivery-note">{{ setting('delivery.earliest_delivery_text') }}</p>
                    <x-product.delivery-rules :product="$product" :earliest="$earliestDelivery" />

                    @if ($displayVariant !== null)
                        {{--
                         | The wishlist holds products, not variants, so it is its
                         | own form (WishlistToggle renders the same POST without
                         | JS); its route is auth-guarded, so a guest is sent to
                         | sign in deliberately.
                         --}}
                        <div class="product-buy-actions">
                            <livewire:storefront.wishlist-toggle :product-id="$product->id" />
                            @if ($canBuy)
                                <button type="submit" form="add-to-cart" class="btn-primary" @disabled(! $anyInStock)>
                                    {{ $anyInStock ? 'ADD TO CART' : 'OUT OF STOCK' }}
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <x-product.reviews :product="$product" :detail="$detail" />

            <x-product.questions :product="$product" />

            @if ($detail->related->isNotEmpty())
                <div class="related-products">
                    <h2 class="inner-title">You may also like</h2>
                    <div class="mini-products">
                        @foreach ($detail->related as $related)
                            @php
                                $relatedImage = $related->images->first();
                            @endphp
                            <a class="mini-product card-link" href="{{ route('product', $related->slug) }}">
                                @if ($relatedImage)
                                    <img src="{{ asset($relatedImage->path) }}" alt="{{ $relatedImage->alt ?? $related->name }}" loading="lazy">
                                @endif
                                <div><b>{{ $related->name }}</b><small>{{ $related->category?->name }}</small></div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
