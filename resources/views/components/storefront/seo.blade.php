{{-- Decided in Florex\Content\View\Components\SeoTags. No price may ever be printed here. --}}
@if (! $indexed)
    <meta name="robots" content="noindex">
@else
    <link rel="canonical" href="{{ $canonical() }}">
    <meta property="og:type" content="{{ $type }}">
    <meta property="og:site_name" content="{{ setting('brand.name') }}">
    <meta property="og:locale" content="en_IN">
    <meta property="og:url" content="{{ $canonical() }}">
    <meta property="og:title" content="{{ $title }}">
    @if (filled($description))
        <meta property="og:description" content="{{ $description }}">
    @endif
    @if ($shareImage())
        <meta property="og:image" content="{{ $shareImage() }}">
    @endif
    <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
@endif
