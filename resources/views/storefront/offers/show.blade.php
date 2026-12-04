@php($offer = $collection->offer)

<x-layouts.storefront :title="$offer->title">
    <x-storefront.breadcrumbs :trail="[['label' => 'Offers', 'url' => route('offers')], ['label' => $offer->title]]" />

    <section class="inner-hero">
        <div class="container">
            <h1>{{ $offer->title }}</h1>

            @if ($offer->description)
                <p>{{ $offer->description }}</p>
            @endif

            @if ($offer->ends_at)
                <p class="offer-window">Ends {{ \App\Support\Dates::date($offer->ends_at) }}</p>
            @endif
        </div>
    </section>

    <section class="section">
        <div class="container">
            {{--
             | An offer whose selection currently resolves to nothing is still a
             | live offer - it says so rather than pretending to be a 404.
             --}}
            @if ($collection->isEmpty())
                <div class="empty-state">
                    <h3>Nothing in this collection right now</h3>
                    <p>Please check back soon.</p>
                    <a href="{{ route('shop') }}" class="primary-btn">SHOP ALL FLOWERS</a>
                </div>
            @else
                <div class="product-grid">
                    @foreach ($collection->products as $product)
                        <x-product.card :product="$product" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
