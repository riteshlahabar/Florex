<x-admin.layout title="Categories" :breadcrumbs="['Catalogue' => null, 'Categories' => null]">
    <x-admin.card title="Categories">
        <x-slot:sub>
            The shop navigation. Every product belongs to a category, and a category page
            includes its sub-categories' products &mdash; so switching a parent off takes its
            children out of the shop with it.
        </x-slot:sub>
        <x-slot:actions>
            <a href="{{ route('admin.catalog.categories.create') }}" class="btn btn-primary"><i data-feather="plus"></i> Add a category</a>
        </x-slot:actions>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.categories.import')"
        :headings="app(\Florex\Catalog\Imports\CategoryImporter::class)->headings()"
        matched-on="Category"
    />

    <livewire:admin.catalog.categories-table />
</x-admin.layout>
