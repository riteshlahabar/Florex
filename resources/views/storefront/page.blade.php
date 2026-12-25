{{--
 | A CMS information page, in the prototype's inner-hero / inner-wrap frame
 | (pages/delivery.html, policies.html). The intro under the heading is the
 | page's meta description, so it stays admin-editable. The body is
 | admin-authored HTML, rendered unescaped: admin content entry is the trust
 | boundary, as it is for any CMS. The seeded bodies use the prototype's own
 | building blocks (page-grid, simple-card, faq-row, flow-card).
 --}}
<x-layouts.storefront :title="$page->meta_title ?? $page->title" :meta-description="$page->meta_description">
    <x-storefront.json-ld :data="\App\Support\Seo\JsonLd::breadcrumbs([[$page->title, route('page', $page->slug)]])" />

    <section class="inner-hero">
        <div class="container">
            <div class="crumb"><a href="{{ route('home') }}">Home</a> &nbsp;&rsaquo;&nbsp; {{ $page->title }}</div>
            <h1>{{ $page->title }}</h1>
            @if ($page->meta_description)
                <p>{{ $page->meta_description }}</p>
            @endif
        </div>
    </section>

    <section class="inner-wrap">
        <div class="container">
            <div class="page-body rich-text">{!! $page->body !!}</div>
        </div>
    </section>
</x-layouts.storefront>
