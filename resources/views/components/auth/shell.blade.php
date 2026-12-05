{{--
 | The prototype's auth screens (pages/login.html, register.html): inner hero,
 | then the two-column auth shell - a photograph with welcome copy on one side,
 | the form on the other. Styles: resources/css/storefront/auth.css.
 --}}
@props([
    'title',
    'heroTitle',
    'heroText',
    'kicker',
    'heading',
    'lead' => null,
    'image' => 'images/florex/pink-rose-bouquet.webp',
])

<x-layouts.storefront :title="$title">
    <section class="inner-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; {{ $heroTitle }}</div>
            <h1>{{ $heroTitle }}</h1>
            <p>{{ $heroText }}</p>
        </div>
    </section>

    <section class="auth-wrap">
        <div class="container">
            <div class="auth-shell">
                <div class="auth-visual">
                    <img src="{{ asset($image) }}" alt="">
                    <div class="auth-visual-copy">
                        <small>WELCOME TO FLOREX</small>
                        <h2>{{ setting('auth.visual_title', 'Flowers make every moment more beautiful.') }}</h2>
                        <p>{{ setting('auth.visual_text', 'Sign in to manage your orders, save your favourites and plan your next delivery.') }}</p>
                    </div>
                </div>

                <div class="auth-content">
                    <span class="auth-kicker">{{ $kicker }}</span>
                    <h1>{{ $heading }}</h1>
                    @if ($lead)
                        <p class="auth-lead">{{ $lead }}</p>
                    @endif

                    <x-form.error-summary />

                    {{ $slot }}

                    <div class="auth-benefits">
                        <span><b>✓</b> Easy order tracking</span>
                        <span><b>✓</b> Saved addresses</span>
                        <span><b>✓</b> Your wishlist</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.storefront>
