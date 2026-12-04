<x-layouts.storefront title="Offers and Collections">
    <x-storefront.breadcrumbs :trail="[['label' => 'Offers']]" />

    <section class="inner-hero">
        <div class="container">
            <h1>Offers &amp; Collections</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($offers->isEmpty())
                <div class="empty-state">
                    <h3>No offers are running right now</h3>
                    <a href="{{ route('shop') }}" class="primary-btn">SHOP ALL FLOWERS</a>
                </div>
            @else
                <div class="offer-grid">
                    @foreach ($offers as $offer)
                        <article class="offer-card">
                            @if ($offer->banner)
                                <a href="{{ route('offer', $offer->slug) }}">
                                    <img src="{{ asset($offer->banner) }}" alt="{{ $offer->title }}" loading="lazy">
                                </a>
                            @endif

                            <div class="offer-card-body">
                                <h3><a href="{{ route('offer', $offer->slug) }}">{{ $offer->title }}</a></h3>

                                @if ($offer->description)
                                    <p>{{ $offer->description }}</p>
                                @endif

                                {{-- Offers run to a window, so say when it closes. --}}
                                @if ($offer->ends_at)
                                    <small>Ends {{ \App\Support\Dates::date($offer->ends_at) }}</small>
                                @endif

                                <a href="{{ route('offer', $offer->slug) }}" class="primary-btn">
                                    VIEW COLLECTION &nbsp; &rarr;
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
