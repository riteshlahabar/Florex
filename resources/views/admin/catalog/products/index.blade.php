<x-admin.layout title="Products">
    <h1>Products</h1>
    <p class="sub">
        The price lives on the <strong>variant</strong>, not here &mdash; so a product
        with no active variant has no price and the shop shows it as unavailable. The
        <em>Buyable</em> filter finds those.
    </p>

    <p>
        <a href="{{ route('admin.catalog.products.create') }}" class="btn brand">Add a product</a>
    </p>

    <x-admin.import-form
        :action="route('admin.catalog.products.import')"
        :headings="app(\Florex\Catalog\Imports\ProductImporter::class)->headings()"
        matched-on="SKU"
    />

    <livewire:admin.catalog.products-table />
</x-admin.layout>
