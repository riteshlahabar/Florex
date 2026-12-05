<x-layouts.storefront
    :title="$product->meta_title ?? $product->name"
    :meta-description="$product->meta_description"
>
    {{--
     | A list, not a label-keyed map: a product named the same as its category
     | ("Roses" in Roses) would collapse to one crumb on a keyed array.
     --}}
    <x-storefront.breadcrumbs :trail="[
        ['label' => $product->category->name, 'url' => route('category', $product->category->slug)],
        ['label' => $product->name],
    ]" />

    <section class="section">
        <div class="container product-detail">
            @php($images = $product->images)

            <div class="product-gallery" data-florex-gallery>
                <div class="gallery-main">
                    @if ($images->isNotEmpty())
                        <img
                            data-gallery-main
                            src="{{ asset($images->first()->path) }}"
                            alt="{{ $images->first()->alt ?? $product->name }}"
                        >
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach ($images as $image)
                            <button
                                type="button"
                                @class(['gallery-thumb', 'active' => $loop->first])
                                data-src="{{ asset($image->path) }}"
                                data-alt="{{ $image->alt ?? $product->name }}"
                                aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                aria-label="Show image {{ $loop->iteration }}"
                            >
                                <img src="{{ asset($image->path) }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="product-summary">
                <span class="product-category">{{ $product->category->name }}</span>
                <h1>{{ $product->name }}</h1>

                <x-product.rating :average="$product->rating_avg" :count="$product->rating_count" />

                {{-- Same variant the shop grid quoted, so the price does not change on arrival. --}}
                <x-product.display-price :product="$product" />

                @php($activeVariants = $product->variants->where('is_active', true))
                @php($displayVariant = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->displayVariant($product))

                {{--
                 | Add to cart.
                 |
                 | The variant choice lives inside this form rather than beside
                 | it, because choosing a variant *is* choosing a price - a
                 | priced list the customer cannot select from tells them the
                 | options exist and then refuses them.
                 |
                 | The pre-selected option is `GetDisplayPriceAction`'s display
                 | variant, the same one the headline price above quotes, so the
                 | price the customer read is the price in the cart if they
                 | change nothing. Asking that Action rather than taking the
                 | first variant is what keeps the two in step.
                 |
                 | No active variant means no price and nothing to add, so the
                 | form is not rendered at all - `x-product.display-price`
                 | already says "Currently unavailable" above.
                 --}}
                @if ($displayVariant !== null)
                    <form method="post" action="{{ route('cart.store') }}" class="add-to-cart">
                        @csrf

                        <x-form.error-summary title="Please check your selection" />

                        @if ($activeVariants->count() > 1)
                            <fieldset class="variant-options">
                                <legend><h4>Choose an option</h4></legend>

                                @foreach ($activeVariants as $variant)
                                    <label class="variant-option">
                                        <input
                                            type="radio"
                                            name="variant_id"
                                            value="{{ $variant->id }}"
                                            @checked((int) old('variant_id', $displayVariant->id) === $variant->id)
                                        >
                                        <span>{{ $variant->name }}</span>
                                        {{-- No badge here: the headline above already states the saving. --}}
                                        <x-product.price
                                            :paise="$variant->price_paise"
                                            :mrp-paise="$variant->mrp_paise"
                                        />
                                    </label>
                                @endforeach
                            </fieldset>
                        @else
                            <input type="hidden" name="variant_id" value="{{ $displayVariant->id }}">
                        @endif

                        <x-form.input
                            name="quantity"
                            label="Quantity"
                            type="number"
                            :value="1"
                            min="1"
                            max="99"
                            inputmode="numeric"
                        />

                        <button type="submit" class="primary-btn">ADD TO CART</button>
                    </form>

                    {{--
                     | The wishlist holds products, not variants - it records
                     | interest, not a priced choice - so it is a second form
                     | rather than a second button on the one above.
                     |
                     | Its route is auth-guarded. A guest posting to it would be
                     | bounced to sign-in and lose the intent, so a guest is sent
                     | there deliberately instead.
                     --}}
                    @auth
                        <form method="post" action="{{ route('account.wishlist.store') }}" class="add-to-wishlist">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                            <button type="submit" class="link-button">&#9825; Save to wishlist</button>
                        </form>
                    @else
                        <a class="link-button" href="{{ route('login') }}">&#9825; Sign in to save this</a>
                    @endauth
                @endif

                {{-- Business rule 2: only admin-configured Nashik PIN codes are serviceable. --}}
                <div class="pin-check">
                    <h4>Check delivery availability</h4>

                    <form method="get" action="{{ route('product', $product->slug) }}">
                        <x-form.input
                            name="pincode"
                            label="Delivery PIN code"
                            :value="request('pincode')"
                            inputmode="numeric"
                            maxlength="6"
                            :help="setting('delivery.pin_check_help')"
                        />
                        <button type="submit" class="primary-btn">CHECK</button>
                    </form>

                    @if ($serviceability)
                        @if ($serviceability->isServiceable)
                            <p class="pin-result pin-ok">
                                Delivery available in {{ $serviceability->areaName }}
                                ({{ $serviceability->pincode }}).
                                Delivery charge {{ $serviceability->deliveryCharge->format() }}.
                            </p>
                        @else
                            <p class="pin-result pin-no">
                                We do not currently deliver to {{ $serviceability->pincode }}.
                            </p>
                        @endif
                    @endif

                    <p class="delivery-note">{{ setting('delivery.earliest_delivery_text') }}</p>
                </div>

                @if ($product->description)
                    <div class="product-description">{{ $product->description }}</div>
                @endif

                @if ($product->care_instructions)
                    <div class="product-care">
                        <h4>Flower care</h4>
                        <p>{{ $product->care_instructions }}</p>
                    </div>
                @endif

                @if (filled($product->contains))
                    <div class="product-contains">
                        <h4>What is included</h4>
                        <ul>
                            @foreach ($product->contains as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    <section class="section reviews-section">
        <div class="container">
            <h2>Customer reviews</h2>

            @php($approvedCount = $detail->approvedReviewCount())

            @if ($approvedCount === 0)
                <p>This flower has no reviews yet.</p>
            @else
                <div class="rating-breakdown">
                    @foreach (array_reverse($detail->ratingBreakdown, true) as $stars => $count)
                        <div class="rating-bar-row">
                            <span>{{ $stars }} &#9733;</span>
                            <span class="rating-bar">
                                <span style="width: {{ round(($count / $approvedCount) * 100) }}%"></span>
                            </span>
                            <span>{{ $count }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="review-list">
                    @foreach ($detail->reviews as $review)
                        <article class="review">
                            <div class="testimonial-stars" aria-hidden="true">{{ str_repeat('★', (int) $review->rating) }}</div>
                            <b>{{ $review->user?->name }}</b>
                            @if ($review->is_verified)
                                <small>Verified purchase</small>
                            @endif
                            <p>{{ $review->body }}</p>
                            <small>{{ \App\Support\Dates::date($review->approved_at) }}</small>
                        </article>
                    @endforeach
                </div>

                {{ $detail->reviews->withQueryString()->links() }}
            @endif
        </div>
    </section>

    @if ($detail->related->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head"><h2>You may also like</h2></div>

                <div class="product-grid">
                    @foreach ($detail->related as $related)
                        <x-product.card :product="$related" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.storefront>
