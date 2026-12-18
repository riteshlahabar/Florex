<x-admin.layout title="Products" :breadcrumbs="['Catalogue' => null, 'Products' => null]">
    <x-admin.card title="Products">
        <x-slot:actions>
            <a href="{{ route('admin.catalog.products.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a product</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.products.import')"
        :headings="$importHeadings"
        matched-on="SKU"
    />

    <livewire:admin.catalog.products-table />
</x-admin.layout>
