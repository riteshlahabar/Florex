<x-admin.layout title="Products" :breadcrumbs="['Catalogue' => null, 'Products' => null]">
    <x-admin.card title="Products">
        <x-slot:sub>
            The price lives on the <strong>variant</strong>, not here &mdash; so a product
            with no active variant has no price and the shop shows it as unavailable. The
            <em>Buyable</em> filter finds those.
        </x-slot:sub>
        <x-slot:actions>
            <a href="{{ route('admin.catalog.products.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a product</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.products.import')"
        :headings="app(\Florex\Catalog\Imports\ProductImporter::class)->headings()"
        matched-on="SKU"
    />

    <livewire:admin.catalog.products-table />
</x-admin.layout>
