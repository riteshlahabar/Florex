{{-- One question of the FAQ list (faqs-field). $key, $row --}}
@php
    $name = fn (string $field): string => "faqs[{$key}][{$field}]";
    $id = fn (string $field): string => "faqs-{$key}-{$field}";
    $error = fn (string $field): ?string => $errors->first("faqs.{$key}.{$field}") ?: null;
    $active = filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL);
@endphp
<div class="border b-r-10 p-3" data-faq-row>
    @if (! empty($row['id']))
        <input type="hidden" name="{{ $name('id') }}" value="{{ $row['id'] }}">
    @endif
    <div class="row g-3">
        <div class="col-md-6" data-invalid="{{ $error('question') ? 'true' : 'false' }}">
            <label class="form-label" for="{{ $id('question') }}">Question <span class="txt-danger">*</span></label>
            <input id="{{ $id('question') }}" class="form-control" name="{{ $name('question') }}" value="{{ $row['question'] ?? '' }}" maxlength="255"
                   aria-invalid="{{ $error('question') ? 'true' : 'false' }}" aria-describedby="{{ $id('question') }}-error">
            @if ($error('question'))<div class="invalid-feedback d-block" id="{{ $id('question') }}-error" role="alert">{{ $error('question') }}</div>@endif
        </div>
        <div class="col-md-6" data-invalid="{{ $error('category') ? 'true' : 'false' }}">
            <label class="form-label" for="{{ $id('category') }}">Group on the FAQ page <span class="txt-danger">*</span></label>
            <input id="{{ $id('category') }}" class="form-control" name="{{ $name('category') }}" value="{{ $row['category'] ?? '' }}" maxlength="120" list="faq-groups"
                   aria-invalid="{{ $error('category') ? 'true' : 'false' }}" aria-describedby="{{ $id('category') }}-error">
            @if ($error('category'))<div class="invalid-feedback d-block" id="{{ $id('category') }}-error" role="alert">{{ $error('category') }}</div>@endif
        </div>
        <div class="col-12" data-invalid="{{ $error('answer') ? 'true' : 'false' }}">
            <label class="form-label" for="{{ $id('answer') }}">Answer <span class="txt-danger">*</span></label>
            <textarea id="{{ $id('answer') }}" class="form-control" name="{{ $name('answer') }}" rows="3" maxlength="5000"
                      aria-invalid="{{ $error('answer') ? 'true' : 'false' }}" aria-describedby="{{ $id('answer') }}-error">{{ $row['answer'] ?? '' }}</textarea>
            @if ($error('answer'))<div class="invalid-feedback d-block" id="{{ $id('answer') }}-error" role="alert">{{ $error('answer') }}</div>@endif
        </div>
        <div class="col-12 d-flex align-items-center gap-2">
            <div class="form-check form-switch me-auto">
                <input type="hidden" name="{{ $name('is_active') }}" value="0">
                <input class="form-check-input" id="{{ $id('is_active') }}" type="checkbox" role="switch" name="{{ $name('is_active') }}" value="1" @checked($active)>
                <label class="form-check-label" for="{{ $id('is_active') }}">Active</label>
            </div>
            <button type="button" class="btn btn-sm btn-light px-2 py-0" data-faq-move="-1" aria-label="Move this question up">&uarr;</button>
            <button type="button" class="btn btn-sm btn-light px-2 py-0" data-faq-move="1" aria-label="Move this question down">&darr;</button>
            <button type="button" class="btn btn-sm btn-outline-danger px-2 py-0" data-faq-remove aria-label="Remove this question">&times;</button>
        </div>
    </div>
</div>
