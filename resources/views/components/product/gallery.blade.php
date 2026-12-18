{{--
 | The product page's photos. `$variant` is the option ticked when the page
 | loads: its own photos when it has any, else the product's
 | (ProductGallery decides which photos).
 |
 | Every other gallery the page can switch to is rendered here too, as a
 | <template data-gallery-for="{variant id}"> per variant with photos and one
 | `data-gallery-for="product"` for the rest. variant-price.js swaps the
 | markup in; it never builds a URL.
 --}}
@props(['product', 'variant' => null])

@php
    use Florex\Catalog\Data\ProductGallery;

    $keyFor = fn ($option): string => $option !== null && $option->images->isNotEmpty() ? (string) $option->id : 'product';
    $withPhotos = $product->variants->where('is_active', true)->filter(fn ($option): bool => $option->images->isNotEmpty());
@endphp

<div class="product-gallery" data-florex-gallery data-gallery-showing="{{ $keyFor($variant) }}">
    <x-product.gallery-photos :gallery="$variant === null ? ProductGallery::for($product) : ProductGallery::forVariant($product, $variant)" />
</div>

@if ($withPhotos->isNotEmpty())
    <template data-gallery-for="product">
        <x-product.gallery-photos :gallery="ProductGallery::for($product)" />
    </template>
    @foreach ($withPhotos as $option)
        <template data-gallery-for="{{ $option->id }}">
            <x-product.gallery-photos :gallery="ProductGallery::forVariant($product, $option)" />
        </template>
    @endforeach
@endif
