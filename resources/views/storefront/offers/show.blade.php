@php
    $offer = $collection->offer;
@endphp

<x-layouts.storefront :title="$offer->title" :meta-description="filled($offer->description) ? \Illuminate\Support\Str::limit($offer->description, 160) : null"
    :share-image="$offer->banner">
    <x-storefront.json-ld :data="\App\Support\Seo\JsonLd::breadcrumbs([
        ['Offers', route('offers')],
        [$offer->title, route('offer', $offer->slug)],
    ])" />

    <section class="flow-hero">
        <div class="container">
            <div class="crumb">
                <a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp;
                <a href="{{ route('offers') }}">Offers</a> &nbsp;&rsaquo;&nbsp; {{ $offer->title }}
            </div>
            <h1>{{ $offer->title }}</h1>
            @if ($offer->description)
                <p>{{ $offer->description }}</p>
            @endif
            @if ($offer->ends_at)
                <p class="offer-window">Ends {{ \App\Support\Dates::date($offer->ends_at) }}</p>
            @endif
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            {{--
             | An offer whose selection currently resolves to nothing is still a
             | live offer - it says so rather than pretending to be a 404.
             --}}
            @if ($collection->isEmpty())
                <div class="flow-card cart-empty">
                    <h2 class="flow-title">Nothing in this collection right now</h2>
                    <p>Please check back soon.</p>
                    <a href="{{ route('shop') }}" class="flow-btn">SHOP ALL FLOWERS &rarr;</a>
                </div>
            @else
                <div class="shop-product-grid offer-products">
                    @foreach ($collection->products as $product)
                        <x-product.card :product="$product" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
