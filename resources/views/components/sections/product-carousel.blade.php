{{--
 | A row of product cards. Which products appear is decided by the section's
 | selection mode (manual | category | featured | newest | offer) in the
 | controller, not here - this component only lays out what it is given.
 --}}
@props(['section', 'products' => []])

@if (filled($products))
    <section class="section shop-section">
        <div class="container">
            <div class="section-heading-row">
                <div class="section-head">
                    @if ($section->subtitle)
                        <span class="sub">{{ $section->subtitle }}</span>
                    @endif
                    <h2>{{ $section->title }}</h2>
                </div>
                <a class="view-all" href="{{ route('shop') }}">VIEW ALL PRODUCTS &nbsp; &nearr;</a>
            </div>

            <div class="product-grid">
                @foreach ($products as $product)
                    <x-product.card :product="$product" />
                @endforeach
            </div>
        </div>
    </section>
@endif
