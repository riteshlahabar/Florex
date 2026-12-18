<x-admin.layout title="Flower colours" :breadcrumbs="['Catalogue' => null, 'Colours' => null]">
    <x-admin.card title="Add a colour">
        <form method="POST" action="{{ route('admin.catalog.colours.store') }}" class="theme-form">
            @csrf
            @include('admin.catalog.colour-fields', ['colour' => null])

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add colour</button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.colours.import')"
        :headings="app(\Florex\Catalog\Imports\ColourImporter::class)->headings()"
        matched-on="Colour"
    />

    <livewire:admin.catalog.colours-table />
</x-admin.layout>
