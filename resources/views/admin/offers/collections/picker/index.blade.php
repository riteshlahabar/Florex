{{--
    The offer form's "Products shown" card body (Livewire OfferProductPicker).
    Nothing is saved from here: the hidden inputs below carry the choice into
    the form's own POST, validated by OfferRequest.
--}}
@php
    $manual = $selectionType === 'manual';
    $byCategory = $selectionType === 'category';
    $typeError = $fieldErrors['selection_type'] ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6" data-invalid="{{ $typeError ? 'true' : 'false' }}">
        <label class="form-label" for="selection_type">Products shown <span class="txt-danger">*</span></label>
        <select id="selection_type" class="form-select" name="selection_type" required wire:model.live="selectionType"
                aria-invalid="{{ $typeError ? 'true' : 'false' }}" aria-describedby="selection_type-error">
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected($selectionType === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($typeError)
            <div class="invalid-feedback d-block" id="selection_type-error" role="alert">{{ $typeError }}</div>
        @endif
    </div>

    <div class="w-100 m-0"></div>

    @if ($manual || $byCategory)
        @include('admin.offers.collections.picker.categories')
    @endif

    @if ($manual)
        @include('admin.offers.collections.picker.products')
    @endif

    @unless ($manual || $byCategory)
        <div class="col-12">
            <p class="form-text mb-0">The offer shows the {{ $selectionType === 'newest' ? 'most recently added' : 'featured' }} flowers on its own; nothing to choose.</p>
        </div>
    @endunless
</div>
