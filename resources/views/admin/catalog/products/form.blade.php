@php($editing = $product !== null)

<x-admin.layout :title="$editing ? 'Edit '.$product->name : 'Add a product'">
    <h1>{{ $editing ? $product->name : 'Add a product' }}</h1>
    <p class="sub">
        A product carries the description and the photos. The <strong>price lives on the
        variant</strong> &mdash; until this product has one active variant, the shop shows
        it as unavailable rather than as free.
    </p>

    <form
        method="POST"
        action="{{ $editing ? route('admin.catalog.products.update', $product) : route('admin.catalog.products.store') }}"
        class="card"
        style="max-width:860px"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <div class="row">
            <x-admin.field name="name" label="Name" :required="true">
                <input id="name" name="name" value="{{ old('name', $product?->name) }}"
                       aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                       aria-describedby="name-error" required>
            </x-admin.field>

            <x-admin.field name="sku" label="SKU" :required="true" help="FLO-ROSE-010">
                <input id="sku" name="sku" value="{{ old('sku', $product?->sku) }}"
                       aria-invalid="{{ $errors->has('sku') ? 'true' : 'false' }}"
                       aria-describedby="sku-error" required>
            </x-admin.field>
        </div>

        <div class="row">
            <x-admin.field name="category_id" label="Category" :required="true">
                <select id="category_id" name="category_id" required
                        aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}"
                        aria-describedby="category_id-error">
                    <option value="">Choose a category</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((int) old('category_id', $product?->category_id) === $id)>
                            {{ $name }}
                        </option>
                    @endforeach
                </select>
            </x-admin.field>

            <x-admin.field name="slug" label="Slug" help="Leave empty to make one from the name.">
                <input id="slug" name="slug" value="{{ old('slug', $product?->slug) }}"
                       aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
                       aria-describedby="slug-error">
            </x-admin.field>

            <x-admin.field name="sort_order" label="Sort order" width="130px">
                <input id="sort_order" name="sort_order" inputmode="numeric"
                       value="{{ old('sort_order', $product?->sort_order ?? 0) }}"
                       aria-describedby="sort_order-error">
            </x-admin.field>
        </div>

        <x-admin.field name="description" label="Description">
            <textarea id="description" name="description" rows="4"
                      aria-describedby="description-error">{{ old('description', $product?->description) }}</textarea>
        </x-admin.field>

        <div class="row">
            <x-admin.field name="contains" label="What's in it" help="One item per line, e.g. 12 red roses.">
                {{-- Stored as a JSON array; the textarea exists so nobody has to type JSON. --}}
                <textarea id="contains" name="contains" rows="4"
                          aria-describedby="contains-error">{{ old('contains', implode("\n", $product?->contains ?? [])) }}</textarea>
            </x-admin.field>

            <x-admin.field name="care_instructions" label="Care instructions">
                <textarea id="care_instructions" name="care_instructions" rows="4"
                          aria-describedby="care_instructions-error">{{ old('care_instructions', $product?->care_instructions) }}</textarea>
            </x-admin.field>
        </div>

        <h2>Colours</h2>
        <p class="sub">What the shop's colour filter matches this product on.</p>
        @php($chosen = collect(old('colours', $editing ? $product->colours->pluck('id')->all() : []))->map('intval')->all())
        <div class="field">
            {{--
                Always submitted, even when nothing is ticked: the empty hidden
                value makes "no colours" a real choice. Without it an untouched
                product would arrive with the field absent, which
                ProductRequest::colourIds() reads as "leave them alone" - so
                clearing every colour would be impossible.
            --}}
            <input type="hidden" name="colours[]" value="">
            @foreach ($colours as $colour)
                <label style="display:inline-block;margin-right:16px">
                    <input type="checkbox" name="colours[]" value="{{ $colour->id }}"
                           @checked(in_array($colour->id, $chosen, true))>
                    <span class="swatch" style="background:{{ $colour->hex }}"></span>
                    {{ $colour->name }}@unless($colour->is_active)<span class="sub"> (off the filter)</span>@endunless
                </label>
            @endforeach
            @error('colours.*')<span class="err">{{ $message }}</span>@enderror
        </div>

        <h2>Search listing</h2>
        <div class="row">
            <x-admin.field name="meta_title" label="Meta title">
                <input id="meta_title" name="meta_title" value="{{ old('meta_title', $product?->meta_title) }}">
            </x-admin.field>
            <x-admin.field name="meta_description" label="Meta description">
                <input id="meta_description" name="meta_description"
                       value="{{ old('meta_description', $product?->meta_description) }}">
            </x-admin.field>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="is_active" value="1"
                       @checked(old('is_active', $product?->is_active ?? true))>
                On sale
            </label>
            <label>
                <input type="checkbox" name="is_featured" value="1"
                       @checked(old('is_featured', $product?->is_featured ?? false))>
                Featured on the homepage
            </label>
        </div>

        <button type="submit" class="go">{{ $editing ? 'Save product' : 'Add product' }}</button>
        <a href="{{ route('admin.catalog.products.index') }}" class="btn">Back to products</a>
    </form>

    @if ($editing)
        @include('admin.catalog.products.variants', ['product' => $product])
        @include('admin.catalog.products.gallery', ['product' => $product])
    @else
        <div class="card" style="max-width:860px">
            <h2 style="margin-top:0">Variants</h2>
            <p class="sub" style="margin:0">
                Save the product first. Variants carry the price, so they are added on the
                edit screen &mdash; a product with none cannot be bought.
            </p>
        </div>
    @endif
</x-admin.layout>
