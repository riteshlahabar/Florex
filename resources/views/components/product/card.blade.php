{{--
 | Product grid tile.
 |
 | The quoted price is delegated to x-product.display-price, which owns the
 | "which variant do we quote" rule, and formatting to x-product.price. Prices
 | live on the variant and never on the product.
 |
 | The product arrives with its category, images and variants already loaded
 | by the repository, so this renders no queries of its own.
 --}}
@props(['product'])

@php
    $image = $product->images->first();
    $mobileImage = $product->relationLoaded('mobileImages') ? $product->mobileImages->first() : null;
    $activeVariants = $product->relationLoaded('variants') ? $product->variants->where('is_active', true) : collect();
    $outOfStock = $activeVariants->isNotEmpty()
        && ! $activeVariants->contains(fn ($v): bool => $v->isInStock());
@endphp

<article class="shop-product-card">
    <div class="shop-product-image">
        @if ($outOfStock)
            <span class="shop-product-tag stock-out">Out of Stock</span>
        @endif
        <x-product.low-stock :item="$product" class="shop-product-tag stock-low" />
        <a class="shop-product-detail-link" href="{{ route('product', $product->slug) }}"
           aria-label="View {{ $product->name }} details">
            @if ($image)
                <picture>
                    @if ($mobileImage)
                        <source media="(max-width: 767px)" srcset="{{ asset($mobileImage->path) }}">
                    @endif
                    <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?? $product->name }}" loading="lazy">
                </picture>
            @endif
        </a>
    </div>

    <div class="shop-product-info">
        @if ($product->category)
            <span class="product-category">{{ $product->category->name }}</span>
        @endif

        <h3><a href="{{ route('product', $product->slug) }}">{{ $product->name }}</a></h3>

        <x-product.labels :product="$product" />

        <x-product.rating :average="$product->rating_avg" :count="$product->rating_count" />

        <x-product.display-price :product="$product" />

        <div class="product-card-actions">
            <a href="{{ route('product', $product->slug) }}">VIEW DETAILS</a>
        </div>
    </div>
</article>
