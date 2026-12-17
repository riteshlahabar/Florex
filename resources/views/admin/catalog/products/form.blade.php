@php($editing = $product !== null)
@php($title = $editing ? 'Edit '.$product->name : 'Add a product')
@php($heading = $editing ? $product->name : 'Add a product')

<x-admin.layout :title="$title" :heading="$heading" :breadcrumbs="['Catalogue' => null, 'Products' => route('admin.catalog.products.index'), $heading => null]">
    <form
        method="POST"
        action="{{ $editing ? route('admin.catalog.products.update', $product) : route('admin.catalog.products.store') }}"
        class="theme-form"
        enctype="multipart/form-data"
    >
        @csrf
        @if ($editing)
            @method('PATCH')
        @endif

        <x-admin.card :title="$heading">
            <x-slot:sub>
                A product carries the description and the photos. The <strong>price lives on the
                variant</strong> &mdash; until this product has one active variant, the shop shows
                it as unavailable rather than as free.
            </x-slot:sub>

            <div class="row g-3">
                <x-admin.field name="name" label="Name" :required="true">
                    <input id="name" class="form-control" name="name" value="{{ old('name', $product?->name) }}"
                           aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                           aria-describedby="name-error" required>
                </x-admin.field>

                <x-admin.field name="sku" label="SKU" :required="true" help="FLO-ROSE-010">
                    <input id="sku" class="form-control" name="sku" value="{{ old('sku', $product?->sku) }}"
                           aria-invalid="{{ $errors->has('sku') ? 'true' : 'false' }}"
                           aria-describedby="sku-error" required>
                </x-admin.field>

                <x-admin.field name="category_id" label="Category / sub-category" :required="true" col="col-md-5"
                               help="When a category has sub-categories, choose the sub-category.">
                    <select id="category_id" class="form-select" name="category_id" required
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

                <x-admin.field name="slug" label="Slug" col="col-md-5" help="Leave empty to make one from the name.">
                    <input id="slug" class="form-control" name="slug" value="{{ old('slug', $product?->slug) }}"
                           aria-invalid="{{ $errors->has('slug') ? 'true' : 'false' }}"
                           aria-describedby="slug-error">
                </x-admin.field>

                <x-admin.field name="sort_order" label="Sort order" col="col-md-2">
                    <input id="sort_order" class="form-control" name="sort_order" inputmode="numeric"
                           value="{{ old('sort_order', $product?->sort_order ?? 0) }}"
                           aria-describedby="sort_order-error">
                </x-admin.field>

                <x-admin.field name="short_description" label="Short description" :required="true" col="col-12" help="One line, shown on cards and at the top of the product page.">
                    <input id="short_description" class="form-control" name="short_description" maxlength="500" required
                           value="{{ old('short_description', $product?->short_description) }}"
                           aria-invalid="{{ $errors->has('short_description') ? 'true' : 'false' }}" aria-describedby="short_description-error">
                </x-admin.field>

                <x-admin.field name="description" label="Full description" col="col-12">
                    <textarea id="description" class="form-control" name="description" rows="4"
                              aria-describedby="description-error">{{ old('description', $product?->description) }}</textarea>
                </x-admin.field>

                <x-admin.field name="contains" label="What's in it" help="One item per line, e.g. 12 red roses.">
                    {{-- Stored as a JSON array; the textarea exists so nobody has to type JSON. --}}
                    <textarea id="contains" class="form-control" name="contains" rows="4"
                              aria-describedby="contains-error">{{ old('contains', implode("\n", $product?->contains ?? [])) }}</textarea>
                </x-admin.field>

                <x-admin.field name="care_instructions" label="Care instructions">
                    <textarea id="care_instructions" class="form-control" name="care_instructions" rows="4"
                              aria-describedby="care_instructions-error">{{ old('care_instructions', $product?->care_instructions) }}</textarea>
                </x-admin.field>

                <x-admin.field name="tax_rate" label="Tax rate (%)" col="col-md-3" help="Default 0. Added on top of each variant's selling price.">
                    <input id="tax_rate" class="form-control" name="tax_rate" inputmode="decimal"
                           value="{{ old('tax_rate', rtrim(rtrim(number_format(($product?->tax_rate_bp ?? 0) / 100, 2, '.', ''), '0'), '.')) }}"
                           aria-invalid="{{ $errors->has('tax_rate') ? 'true' : 'false' }}" aria-describedby="tax_rate-error">
                </x-admin.field>

                @unless ($editing)
                    <x-admin.image-upload name="main_desktop" label="Main desktop image" :required="true" col="col-md-6" />
                    <x-admin.image-upload name="main_mobile" label="Main mobile image" col="col-md-6"
                                          help="Optional. Phones use the desktop image, cropped, without one." />
                @endunless
            </div>
        </x-admin.card>

        <x-admin.card title="Colours" sub="What the shop's colour filter matches this product on.">
            @php($chosen = collect(old('colours', $editing ? $product->colours->pluck('id')->all() : []))->map('intval')->all())
            {{--
                Always submitted, even when nothing is ticked: the empty hidden
                value makes "no colours" a real choice. Without it an untouched
                product would arrive with the field absent, which
                ProductRequest::colourIds() reads as "leave them alone" - so
                clearing every colour would be impossible.
            --}}
            <input type="hidden" name="colours[]" value="">
            @foreach ($colours as $colour)
                <div class="form-check form-check-inline">
                    <input class="form-check-input checkbox-primary" id="colour-{{ $colour->id }}" type="checkbox"
                           name="colours[]" value="{{ $colour->id }}"
                           @checked(in_array($colour->id, $chosen, true))>
                    <label class="form-check-label" for="colour-{{ $colour->id }}">
                        <span class="d-inline-block rounded border align-middle me-1" style="width:14px;height:14px;background:{{ $colour->hex }}"></span>
                        {{ $colour->name }}@unless($colour->is_active)<span class="f-light"> (off the filter)</span>@endunless
                    </label>
                </div>
            @endforeach
            @error('colours.*')<div class="invalid-feedback d-block" id="colours-error" role="alert">{{ $message }}</div>@enderror
        </x-admin.card>

        <x-admin.card title="Product settings">
            <div class="row g-3">
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
                               @checked(old('is_active', $product?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">On sale</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_featured" type="checkbox" role="switch" name="is_featured" value="1"
                               @checked(old('is_featured', $product?->is_featured ?? false))>
                        <label class="form-check-label" for="is_featured">Featured on the homepage</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save product' : 'Add product' }}</button>
                <a href="{{ route('admin.catalog.products.index') }}" class="btn btn-light">Back to products</a>
            </div>
        </x-admin.card>
    </form>

    @if ($editing)
        @include('admin.catalog.products.variants', ['product' => $product])
        @include('admin.catalog.products.gallery', ['product' => $product])

        <x-admin.card title="Delete this product">
            @error('product')
                <div class="alert alert-light-danger" role="alert">{{ $message }}</div>
            @enderror
            <p class="f-light">Permanent - the product, its variants and photos are removed. Only possible when it has never been ordered or reviewed and no offer or homepage section lists it; otherwise switch it off.</p>
            <form method="POST" action="{{ route('admin.catalog.products.destroy', $product) }}"
                  onsubmit="return confirm('Delete {{ e($product->name) }} permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete product</button>
            </form>
        </x-admin.card>
    @else
        <x-admin.card title="Variants">
            <p class="f-light mb-0">
                Save the product first. Variants carry the price, so they are added on the
                edit screen &mdash; a product with none cannot be bought.
            </p>
        </x-admin.card>
    @endif
</x-admin.layout>
