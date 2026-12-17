{{-- The prototype's pages/product-details.html, with every value from the catalogue. --}}
@php
    $images = $product->images;
    $activeVariants = $product->variants->where('is_active', true);
    $displayVariant = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->displayVariant($product);
@endphp

<x-layouts.storefront :title="$product->meta_title ?? $product->name" :meta-description="$product->meta_description">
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
                <div class="product-gallery" data-florex-gallery>
                    <div class="gallery-main">
                        @if ($images->isNotEmpty())
                            {{-- Phones see the main mobile image until a thumbnail is chosen (gallery.js drops the <source>). --}}
                            <picture>
                                @if ($product->relationLoaded('mobileImages') && $product->mobileImages->isNotEmpty())
                                    <source data-gallery-mobile media="(max-width: 767px)" srcset="{{ asset($product->mobileImages->first()->path) }}">
                                @endif
                                <img data-gallery-main src="{{ asset($images->first()->path) }}" alt="{{ $images->first()->alt ?? $product->name }}">
                            </picture>
                        @endif
                    </div>
                    @if ($images->count() > 1)
                        <div class="gallery-thumbs">
                            @foreach ($images as $image)
                                <button type="button" @class(['gallery-thumb', 'active' => $loop->first])
                                    data-src="{{ asset($image->path) }}" data-alt="{{ $image->alt ?? $product->name }}"
                                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Show image {{ $loop->iteration }}">
                                    <img src="{{ asset($image->path) }}" alt="" loading="lazy">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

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

                    {{-- Same variant the shop grid quoted, so the price does not change on arrival. --}}
                    <x-product.display-price :product="$product" class="price-display" />

                    {{--
                     | Add to cart. The variant choice lives inside this form
                     | because choosing a variant *is* choosing a price. The
                     | pre-selected option is GetDisplayPriceAction's display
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
                    @if ($displayVariant !== null)
                        @php
                            $inStock = fn ($v): bool => (int) $v->stock - (int) $v->reserved_stock > 0;
                            $anyInStock = $activeVariants->contains(fn ($v): bool => $inStock($v));
                        @endphp
                        @unless ($anyInStock)
                            <p class="stock-badge out" role="status">Out of Stock</p>
                        @endunless
                        <form method="post" action="{{ route('cart.store') }}" class="add-to-cart" id="add-to-cart">
                            @csrf
                            <x-form.error-summary title="Please check your selection" />

                            @if ($activeVariants->count() > 1)
                                <fieldset class="variant-fieldset">
                                    <legend class="variant-label">Choose an option</legend>
                                    <div class="variant-options">
                                        @foreach ($activeVariants as $variant)
                                            <label class="variant-card">
                                                <input type="radio" name="variant_id" value="{{ $variant->id }}" @disabled(! $inStock($variant))
                                                    @checked((int) old('variant_id', $displayVariant->id) === $variant->id)>
                                                @if ($images->isNotEmpty())
                                                    <img src="{{ asset($images->first()->path) }}" alt="">
                                                @endif
                                                <span>{{ $variant->name }}</span>
                                                <b>{{ $variant->price_paise->format() }}</b>
                                                @unless ($inStock($variant))<small class="stock-badge out">Out of stock</small>@endunless
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @else
                                <input type="hidden" name="variant_id" value="{{ $displayVariant->id }}">
                            @endif

                            <x-form.input name="quantity" label="Quantity" type="number" :value="1"
                                min="1" max="99" inputmode="numeric" wrap="quantity-field" />
                        </form>
                    @endif

                    {{-- Business rule 2: only admin-configured Nashik PIN codes are serviceable. --}}
                    <div class="delivery-picker">
                        <b>⌖ &nbsp; Check delivery availability</b>
                        <form method="get" action="{{ route('product', $product->slug) }}">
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

                    @if ($displayVariant?->sku)
                        <div class="sku-line">SKU Number: <b>{{ $displayVariant->sku }}</b></div>
                    @endif

                    <p class="delivery-note">{{ setting('delivery.earliest_delivery_text') }}</p>

                    @if ($displayVariant !== null)
                        {{--
                         | The wishlist holds products, not variants, so it is its
                         | own form (WishlistToggle renders the same POST without
                         | JS); its route is auth-guarded, so a guest is sent to
                         | sign in deliberately.
                         --}}
                        <div class="product-buy-actions">
                            <livewire:storefront.wishlist-toggle :product-id="$product->id" />
                            <button type="submit" form="add-to-cart" class="btn-primary" @disabled(! $anyInStock)>
                                {{ $anyInStock ? 'ADD TO CART' : 'OUT OF STOCK' }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <x-product.reviews :product="$product" :detail="$detail" />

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
