{{--
 | A CMS information page. The body is admin-authored HTML, rendered
 | unescaped: admin content entry is the trust boundary, as it is for any CMS.
 --}}
<x-layouts.storefront :title="$page->meta_title ?? $page->title" :meta-description="$page->meta_description">
    <x-storefront.breadcrumbs :trail="[['label' => $page->title]]" />

    <section class="inner-hero">
        <div class="container">
            <h1>{{ $page->title }}</h1>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="page-body rich-text">{!! $page->body !!}</div>
        </div>
    </section>
</x-layouts.storefront>
