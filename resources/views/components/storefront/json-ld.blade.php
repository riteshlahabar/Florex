{{-- Structured data. JsonLd::encode escapes <, >, & and quotes, so the text in it cannot leave the script tag. --}}
@props(['data'])

<script type="application/ld+json">{!! \App\Support\Seo\JsonLd::encode($data) !!}</script>
