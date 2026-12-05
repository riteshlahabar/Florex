<x-admin.layout title="Flower colours">
    <h1>Flower colours</h1>
    <p class="sub">
        The swatches behind the shop's <strong>Flower Colour</strong> filter. A colour
        that is switched off disappears from the filter but keeps its product tags, so
        switching it back on restores them.
    </p>

    <div class="card" style="max-width:640px">
        <h2 style="margin-top:0">Add a colour</h2>
        <form method="POST" action="{{ route('admin.catalog.colours.store') }}">
            @csrf
            <div class="row">
                <div class="field">
                    <label for="name">Name <span class="req">*</span></label>
                    <input id="name" name="name" value="{{ old('name') }}"
                           aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" required>
                    @error('name')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="hex">Hex code <span class="req">*</span></label>
                    <input id="hex" name="hex" value="{{ old('hex', '#') }}" placeholder="#b4245c"
                           aria-invalid="{{ $errors->has('hex') ? 'true' : 'false' }}" required>
                    @error('hex')<span class="err">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="row">
                <div class="field">
                    <label for="slug">Slug</label>
                    <input id="slug" name="slug" value="{{ old('slug') }}"
                           aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}">
                    {{-- Derived from the name when left empty, so staff need not know what a slug is. --}}
                    <span class="sub">Leave empty to make one from the name.</span>
                    @error('slug')<span class="err">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" inputmode="numeric"
                           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}">
                    @error('sort_order')<span class="err">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="field">
                <label><input type="checkbox" name="is_active" value="1" checked> Offer it in the filter</label>
            </div>
            <button type="submit" class="go">Add colour</button>
        </form>
    </div>

    <x-admin.import-form
        :action="route('admin.catalog.colours.import')"
        :headings="app(\Florex\Catalog\Imports\ColourImporter::class)->headings()"
        matched-on="slug"
    />

    <livewire:admin.catalog.colours-table />
</x-admin.layout>
