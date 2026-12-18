{{--
 | Server error. Deliberately NOT the storefront layout: the layout's menus,
 | cart badge and settings all need the database, which may be the very thing
 | that failed. Each setting read is rescued, so a dead database still gets a
 | branded page with the seeded wording rather than a second exception.
 --}}
@php
    $copy = fn (string $key, string $fallback): string => rescue(fn () => setting($key, $fallback), $fallback, false) ?? $fallback;
    $title = $copy('errors.server_error_title', 'Something went wrong');
    $brand = $copy('brand.name', 'FLOREX');
    $logo = $copy('brand.logo', 'images/florex/florex-logo.webp');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | {{ $brand }}</title>
    @vite(['resources/css/storefront.css'])
</head>
<body>
    <header>
        <div class="header-top">
            <div class="container header-row">
                <a class="logo" href="{{ url('/') }}"><img src="{{ asset($logo) }}" alt="{{ $brand }}"></a>
            </div>
        </div>
    </header>

    <main>
        <x-storefront.error-panel
            code="500"
            :title="$title"
            :text="$copy('errors.server_error_text', 'We could not load this page just now. Please try again in a few minutes.')"
            :home-label="$copy('errors.home_button', 'BACK TO HOME')"
            :shop-label="$copy('errors.shop_button', 'SHOP FLOWERS')"
        />
    </main>
</body>
</html>
