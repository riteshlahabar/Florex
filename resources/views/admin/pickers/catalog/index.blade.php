{{--
    The shared catalog picker (Livewire CatalogPicker: offers, homepage product
    carousels). Nothing is saved from here: the hidden inputs carry the choice
    into the page form's own POST, named by the component ($fields).
--}}
@php
    $typeError = $fieldErrors['selection'] ?? null;
    $selectionId = str_replace(['[', ']'], ['.', ''], $fields['selection']);
@endphp

<div class="row g-3">
    <div class="col-md-6" data-invalid="{{ $typeError ? 'true' : 'false' }}">
        <label class="form-label" for="{{ $selectionId }}">{{ $label }} <span class="txt-danger">*</span></label>
        <select id="{{ $selectionId }}" class="form-select" name="{{ $fields['selection'] }}" required wire:model.live="selectionType"
                aria-invalid="{{ $typeError ? 'true' : 'false' }}" aria-describedby="{{ $selectionId }}-error">
            @foreach ($types as $key => $typeLabel)
                <option value="{{ $key }}" @selected($selectionType === $key)>{{ $typeLabel }}</option>
            @endforeach
        </select>
        @if ($typeError)
            <div class="invalid-feedback d-block" id="{{ $selectionId }}-error" role="alert">{{ $typeError }}</div>
        @endif
    </div>

    <div class="w-100 m-0"></div>

    @if ($manual || $byCategory)
        @include('admin.pickers.catalog.categories')
    @endif

    @if ($manual)
        @include('admin.pickers.catalog.products')
    @endif

    @unless ($manual || $byCategory)
        <div class="col-12">
            <p class="form-text mb-0">{{ $help['automatic_'.$selectionType] ?? $help['automatic'] }}</p>
        </div>
    @endunless
</div>
