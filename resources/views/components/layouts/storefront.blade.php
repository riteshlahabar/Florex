{{--
 | Storefront layout. Every string, image and link below comes from the
 | settings table or a menu row - nothing customer-facing is hardcoded here.
 |
 | Chrome data (menus) is passed in by the storefront view composer rather
 | than queried here: a Blade view never touches the database.
 --}}
@props([
    'title' => null,
    'metaDescription' => null,
    'bodyClass' => null,
    // Search engines and sharing: the page's own picture and kind, and whether it stays out of search.
    'shareImage' => null,
    'shareType' => 'website',
    'noindex' => false,
    // App\Support\Analytics\AnalyticsEvent objects this page reports.
    'events' => [],
])

@php
    $pageTitle = \App\Support\Html\PageTitle::make($title, setting('brand.name'), setting('seo.default_title'));
    $pageDescription = $metaDescription ?? setting('seo.default_description');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <x-storefront.seo :title="$pageTitle" :description="$pageDescription" :image="$shareImage" :type="$shareType" :noindex="$noindex" />

    @if (setting('brand.favicon'))
        <link rel="icon" href="{{ asset(setting('brand.favicon')) }}">
    @endif

    @vite(['resources/css/storefront.css', 'resources/js/storefront.js'])
    @stack('head')
</head>
<body @class([$bodyClass])>
    <x-storefront.top-strip />

    <header>
        <x-storefront.header :cart-count="$cartCount ?? 0" />
        <x-storefront.nav :items="$headerMenu ?? null" />
    </header>

    <main>
        {{--
         | The status flash is rendered here rather than per page, so a new
         | page cannot ship without it - the same reason the chrome composer
         | attaches the navigation to this layout.
         --}}
        <x-storefront.flash />

        {{ $slot }}
    </main>

    <x-storefront.footer :menus="$footerMenus ?? []" />

    {{-- Single toast target for the whole storefront; see resources/js/storefront/toast.js --}}
    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <x-storefront.analytics :events="$events" :off="$noindex" />

    @stack('scripts')
</body>
</html>
