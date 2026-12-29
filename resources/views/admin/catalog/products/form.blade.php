@php($editing = $product !== null)
@php($title = $editing ? 'Edit '.$product->name : 'Add a product')
@php($heading = $editing ? $product->name : 'Add a product')

@php($form = \App\Support\Admin\FormState::main('product'))
<x-admin.layout :title="$title" :heading="$heading" :breadcrumbs="['Catalogue' => null, 'Products' => route('admin.catalog.products.index'), $heading => null]">
    <form novalidate
        method="POST"
        action="{{ $editing ? route('admin.catalog.products.update', $product) : route('admin.catalog.products.store') }}"
        class="theme-form"
        data-product-form
        enctype="multipart/form-data"
    >
        @csrf
        {{ $form->marker() }}
        @if ($errors->any() && session('photos_again'))
            <div class="alert alert-light-warning txt-warning" role="alert">
                Nothing was saved. The browser has cleared the photos you chose &mdash; please choose them again where marked below.
            </div>
        @endif
        @if ($editing)
            @method('PATCH')
        @endif

        <x-admin.card :title="$heading">

            <div class="row g-3">
                <x-admin.field :form="$form" name="name" label="Name" :required="true">
                    <input id="name" class="form-control" name="name" value="{{ $form->old('name', $product?->name) }}"
                           aria-invalid="{{ $form->hasError('name') ? 'true' : 'false' }}"
                           aria-describedby="name-error" required>
                </x-admin.field>

                <x-admin.field :form="$form" name="sku" label="SKU" :required="true" help="FLO-ROSE-010">
                    <input id="sku" class="form-control" name="sku" value="{{ $form->old('sku', $product?->sku) }}"
                           aria-invalid="{{ $form->hasError('sku') ? 'true' : 'false' }}"
                           aria-describedby="sku-error" required>
                </x-admin.field>

                @include('admin.catalog.products.category-fields')

                @include('admin.catalog.products.details')

                <x-admin.field :form="$form" name="short_description" label="Short description" :required="true" help="One line, shown on cards and at the top of the product page.">
                    <input id="short_description" class="form-control" name="short_description" maxlength="500" required
                           value="{{ $form->old('short_description', $product?->short_description) }}"
                           aria-invalid="{{ $form->hasError('short_description') ? 'true' : 'false' }}" aria-describedby="short_description-error">
                </x-admin.field>

                <x-admin.field :form="$form" name="tax_rate" label="Tax rate (%)" help="Default 0. Added on top of each variant's selling price.">
                    <input id="tax_rate" class="form-control" name="tax_rate" inputmode="decimal"
                           value="{{ $form->old('tax_rate', rtrim(rtrim(number_format(($product?->tax_rate_bp ?? 0) / 100, 2, '.', ''), '0'), '.')) }}"
                           aria-invalid="{{ $form->hasError('tax_rate') ? 'true' : 'false' }}" aria-describedby="tax_rate-error">
                </x-admin.field>

                <x-admin.field :form="$form" name="contains" label="What's in it" help="One item per line, e.g. 12 red roses.">
                    {{-- Stored as a JSON array; the textarea exists so nobody has to type JSON. --}}
                    <textarea id="contains" class="form-control" name="contains" rows="4"
                              aria-describedby="contains-error">{{ $form->old('contains', implode("\n", $product?->contains ?? [])) }}</textarea>
                </x-admin.field>

                <x-admin.field :form="$form" name="care_instructions" label="Care instructions">
                    <textarea id="care_instructions" class="form-control" name="care_instructions" rows="4"
                              aria-describedby="care_instructions-error">{{ $form->old('care_instructions', $product?->care_instructions) }}</textarea>
                </x-admin.field>

                @php($chosen = collect($form->old('colours', $editing ? $product->colours->pluck('id')->all() : []))->map(fn (mixed $id): int => (int) $id)->all())
                <x-admin.field :form="$form" name="colours.*" id="colours" label="Colour" col="col-12">
                    {{--
                        Always submitted, so ticking none is a real choice: an absent
                        field is read by ProductRequest::colourIds() as "leave them alone".
                    --}}
                    <input type="hidden" name="colours[]" value="">
                    <div id="colours" class="d-flex flex-wrap align-items-center gap-3">
                        @foreach ($colours as $colour)
                            <div class="form-check m-0">
                                <input class="form-check-input checkbox-primary" id="colour-{{ $colour->id }}" type="checkbox"
                                       name="colours[]" value="{{ $colour->id }}" @checked(in_array($colour->id, $chosen, true))>
                                <label class="form-check-label text-nowrap" for="colour-{{ $colour->id }}">
                                    <span class="d-inline-block rounded border align-middle me-1" style="width:14px;height:14px;background:{{ $colour->hex }}"></span>{{ $colour->name }}@unless($colour->is_active)<span class="f-light"> (off the filter)</span>@endunless
                                </label>
                            </div>
                        @endforeach
                    </div>
                </x-admin.field>

                <x-admin.field :form="$form" name="description" label="Full description" col="col-12">
                    <textarea id="description" class="form-control" name="description" rows="4"
                              aria-describedby="description-error">{{ $form->old('description', $product?->description) }}</textarea>
                </x-admin.field>

            </div>
        </x-admin.card>

        @unless ($editing)
            <x-admin.card title="Photos">
                <div class="row g-3">
                    <x-admin.image-upload :form="$form" name="main_desktop" label="Main desktop image" :required="true" help="The cover in the shop." />
                    <x-admin.image-upload :form="$form" name="main_mobile" label="Main mobile image"
                                          help="Optional. Phones use the desktop image, cropped, without one." />
                    @foreach (['gallery_desktop_files' => 'Desktop gallery photos', 'gallery_mobile_files' => 'Mobile gallery photos'] as $gallery => $galleryLabel)
                        <x-admin.field :form="$form" :name="$gallery.'*'" :id="$gallery" :label="$galleryLabel" help="Optional. You can choose several at once.">
                            <div data-image-upload>
                                <div>
                                    <input id="{{ $gallery }}" class="form-control" type="file" name="{{ $gallery }}[]" multiple
                                           accept="image/jpeg,image/png,image/webp"
                                           aria-invalid="{{ $form->hasError($gallery.'*') ? 'true' : 'false' }}" aria-describedby="{{ $gallery }}-error">
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-2" data-previews></div>
                            </div>
                            <x-admin.photo-again :field="$gallery" />
                        </x-admin.field>
                    @endforeach
                </div>
            </x-admin.card>
        @endunless


        @include('admin.catalog.products.variants')
        @include('admin.catalog.products.booking')
        @include('admin.catalog.products.seo')

        <x-admin.card title="Product settings">
            <div class="row g-3">
                <x-admin.field :form="$form" name="sort_order" label="Sort order" help="Lowest first.">
                    <input id="sort_order" class="form-control" name="sort_order" inputmode="numeric" data-whole
                           value="{{ $form->old('sort_order', $product?->sort_order ?? 0) }}"
                           aria-describedby="sort_order-error">
                </x-admin.field>
                <div class="col-md-6">
                    <span class="form-label d-block">Shop settings</span>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
                               @checked($form->old('is_active', $product?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">On sale</label>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_featured" value="0">
                        <input class="form-check-input" id="is_featured" type="checkbox" role="switch" name="is_featured" value="1"
                               @checked($form->old('is_featured', $product?->is_featured ?? false))>
                        <label class="form-check-label" for="is_featured">Featured on the homepage</label>
                    </div>
                    @foreach (\Florex\Catalog\Enums\ProductLabel::cases() as $label)
                        @php($column = $label->column())
                        <div class="form-check form-switch">
                            <input type="hidden" name="{{ $column }}" value="0">
                            <input class="form-check-input" id="{{ $column }}" type="checkbox" role="switch" name="{{ $column }}" value="1"
                                   @checked($form->old($column, $product?->{$column} ?? false))>
                            <label class="form-check-label" for="{{ $column }}">{{ $label->label() }} label</label>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $editing ? 'Save product' : 'Add product' }}</button>
                <a href="{{ route('admin.catalog.products.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>

    @if ($editing)
        @include('admin.catalog.products.gallery', ['product' => $product])
        @include('admin.catalog.products.keep')

        <x-admin.card title="Delete this product">
            @error('product')
                <div class="alert alert-light-danger" role="alert">{{ $message }}</div>
            @enderror
            <p class="f-light">Permanent - the product, its variants and photos are removed. Only possible when it has never been ordered or reviewed and no offer or homepage section lists it; otherwise archive it.</p>
            <form novalidate method="POST" action="{{ route('admin.catalog.products.destroy', $product) }}"
                  onsubmit="return confirm({{ Illuminate\Support\Js::from("Delete {$product->name} permanently?") }});">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete product</button>
            </form>
        </x-admin.card>
    @endif
</x-admin.layout>
