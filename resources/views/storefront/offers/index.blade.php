{{-- Offers, in the prototype's pages/offers.html markup: optional coupon banner, then collection cards. --}}
<x-layouts.storefront title="Offers and Collections">
    <section class="flow-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; Offers &amp; Flower Collections</div>
            <h1>Offers &amp; Flower Collections</h1>
            <p>Explore featured flowers and current savings from FLOREX.</p>
        </div>
    </section>

    <section class="flow-section">
        <div class="container">
            {{-- Shown only when the admin has chosen a coupon to promote. --}}
            @if (filled(setting('offers.banner_coupon_code')))
                <div class="flow-card offer-banner">
                    <div>
                        <span class="flow-eyebrow">COUPON</span>
                        <h2>{{ setting('offers.banner_title', 'A little extra joy with FLOREX') }}</h2>
                        <p>{{ setting('offers.banner_text', 'Apply the code at checkout to see your discount.') }}</p>
                    </div>
                    <div class="offer-code">
                        <b>{{ setting('offers.banner_coupon_code') }}</b><br><small>USE AT CHECKOUT</small>
                    </div>
                </div>
            @endif

            @if ($offers->isEmpty())
                <div class="flow-card cart-empty">
                    <h2 class="flow-title">No offers are running right now</h2>
                    <a href="{{ route('shop') }}" class="flow-btn">SHOP ALL FLOWERS &rarr;</a>
                </div>
            @else
                <div class="flow-grid">
                    @foreach ($offers as $offer)
                        <a class="flow-card offer-card" href="{{ route('offer', $offer->slug) }}">
                            @if ($offer->banner)
                                <img src="{{ asset($offer->banner) }}" alt="{{ $offer->title }}" loading="lazy">
                            @endif
                            {{-- Offers run to a window, so say when it closes. --}}
                            <span class="flow-eyebrow">
                                @if ($offer->ends_at)
                                    ENDS {{ \App\Support\Dates::date($offer->ends_at) }}
                                @else
                                    FLOREX COLLECTION
                                @endif
                            </span>
                            <h3>{{ $offer->title }}</h3>
                            @if ($offer->description)
                                <p>{{ $offer->description }}</p>
                            @endif
                            <b class="offer-cta">VIEW COLLECTION &rarr;</b>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
</x-layouts.storefront>
