{{--
    The variants of the product form. They are saved with the product, in one
    go (SaveProductWithVariantsAction), so there is no form of their own here.

    Prices are typed in rupees and stored as integer paise, converted once in
    ValidatesVariantRows. One row is the default: its price is the one the shop
    quotes, and the radio buttons allow only one.

    Rows come from what was typed when the form came back with errors, else
    from the saved variants; a new product starts with one empty row. The
    script adds rows from the <template>.
--}}
@php
    $savedVariants = $product?->variants ?? collect();
    $typed = $form->old('variants');

    $rows = is_array($typed)
        ? array_map(fn ($row) => $savedVariants->firstWhere('id', (int) ($row['id'] ?? 0)), $typed)
        : $savedVariants->values()->all();

    if ($rows === [] && ! $editing) {
        $rows = [null];
    }

    $savedDefault = $savedVariants->values()->search(fn ($variant) => $variant->is_default);
    $defaultRow = $form->old('default_variant', $editing ? ($savedDefault === false ? null : $savedDefault) : array_key_first($rows));
    $nextKey = $rows === [] ? 0 : (int) max(array_keys($rows)) + 1;
@endphp

<x-admin.card title="Variants">
    @if ($editing && $savedVariants->where('is_active', true)->isEmpty())
        <div class="alert alert-light-warning txt-warning" role="alert">
            This product has no variant on sale, so it has no price and nobody can buy it.
        </div>
    @endif

    @foreach (['variants', 'default_variant'] as $field)
        @if ($form->hasError($field))
            <div class="invalid-feedback d-block mb-3" data-invalid="true" role="alert">{{ $form->errors()->first($field) }}</div>
        @endif
    @endforeach

    <div data-variant-rows data-next-key="{{ $nextKey }}">
        @foreach ($rows as $key => $variant)
            @include('admin.catalog.products.variant-fields', ['key' => $key, 'variant' => $variant, 'number' => $loop->iteration, 'required' => true])
        @endforeach
        @if ($rows === [])
            {{-- Only without JavaScript. Left empty, it is not a variant. --}}
            <noscript>@include('admin.catalog.products.variant-fields', ['key' => $nextKey, 'variant' => null, 'number' => 1, 'required' => false])</noscript>
        @endif
    </div>

    <button type="button" class="btn btn-outline-primary" data-add-variant hidden>Add another variant</button>

    <template data-variant-template>
        @include('admin.catalog.products.variant-fields', ['key' => '__KEY__', 'variant' => null, 'number' => 0, 'required' => true])
    </template>
</x-admin.card>

<script src="{{ asset('admin/js/product-form.js') }}?v={{ filemtime(public_path('admin/js/product-form.js')) }}" defer></script>
<script src="{{ asset('admin/js/variant-photos.js') }}?v={{ filemtime(public_path('admin/js/variant-photos.js')) }}" defer></script>
