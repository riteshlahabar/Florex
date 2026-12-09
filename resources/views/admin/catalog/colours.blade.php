<x-admin.layout title="Flower colours" :breadcrumbs="['Catalogue' => null, 'Colours' => null]">
    <x-admin.card title="Add a colour">
        <x-slot:sub>
            The swatches behind the shop's <strong>Flower Colour</strong> filter. A colour
            that is switched off disappears from the filter but keeps its product tags, so
            switching it back on restores them.
        </x-slot:sub>

        <form method="POST" action="{{ route('admin.catalog.colours.store') }}" class="theme-form">
            @csrf
            <div class="row g-3">
                <x-admin.field name="name" label="Name" :required="true" col="col-md-3">
                    <input id="name" class="form-control" name="name" value="{{ old('name') }}"
                           aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" required>
                </x-admin.field>

                <x-admin.field name="hex" label="Hex code" :required="true" col="col-md-3">
                    <input id="hex" class="form-control" name="hex" value="{{ old('hex', '#') }}" placeholder="#b4245c"
                           aria-invalid="{{ $errors->has('hex') ? 'true' : 'false' }}" required>
                </x-admin.field>

                {{-- Derived from the name when left empty, so staff need not know what a slug is. --}}
                <x-admin.field name="slug" label="Slug" col="col-md-4" help="Leave empty to make one from the name.">
                    <input id="slug" class="form-control" name="slug" value="{{ old('slug') }}"
                           aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}">
                </x-admin.field>

                <x-admin.field name="sort_order" label="Sort order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" value="{{ old('sort_order', 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}">
                </x-admin.field>

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">Offer it in the filter</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add colour</button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.import-form
        :action="route('admin.catalog.colours.import')"
        :headings="app(\Florex\Catalog\Imports\ColourImporter::class)->headings()"
        matched-on="slug"
    />

    <livewire:admin.catalog.colours-table />
</x-admin.layout>
