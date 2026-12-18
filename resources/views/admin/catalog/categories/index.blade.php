<x-admin.layout title="Categories" :breadcrumbs="['Catalogue' => null, 'Categories' => null]">
    <x-admin.card title="Categories">
        <x-slot:actions>
            <a href="{{ route('admin.catalog.categories.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a category</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.categories.import')"
        :headings="$importHeadings"
        matched-on="Category"
    />

    <livewire:admin.catalog.categories-table />
</x-admin.layout>
