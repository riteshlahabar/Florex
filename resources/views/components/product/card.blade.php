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

@php($image = $product->images->first())

<article class="shop-product-card">
    <div class="shop-product-image">
        <a class="shop-product-detail-link" href="{{ route('product', $product->slug) }}"
           aria-label="View {{ $product->name }} details">
            @if ($image)
                <img src="{{ asset($image->path) }}" alt="{{ $image->alt ?? $product->name }}" loading="lazy">
            @endif
        </a>
    </div>

    <div class="shop-product-info">
        @if ($product->category)
            <span class="product-category">{{ $product->category->name }}</span>
        @endif

        <h3><a href="{{ route('product', $product->slug) }}">{{ $product->name }}</a></h3>

        <x-product.rating :average="$product->rating_avg" :count="$product->rating_count" />

        <x-product.display-price :product="$product" />

        <div class="product-card-actions">
            <a href="{{ route('product', $product->slug) }}">VIEW DETAILS</a>
        </div>
    </div>
</article>
