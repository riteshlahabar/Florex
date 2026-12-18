{{--
 | The body of the storefront error pages, in the prototype's inner-hero /
 | flow-card frame. Copy is passed in already resolved, so the 500 page can
 | hand over its fallbacks without touching the settings table.
 --}}
@props(['code', 'title', 'text', 'homeLabel', 'shopLabel'])

<section class="inner-hero">
    <div class="container">
        <h1>{{ $title }}</h1>
    </div>
</section>

<section class="inner-wrap">
    <div class="container">
        <div class="flow-card error-panel">
            <span class="error-code" aria-hidden="true">{{ $code }}</span>
            <p>{{ $text }}</p>
            <div class="error-actions">
                <a class="flow-btn" href="{{ route('home') }}">{{ $homeLabel }}</a>
                <a class="flow-btn light" href="{{ route('shop') }}">{{ $shopLabel }}</a>
            </div>
        </div>
    </div>
</section>
