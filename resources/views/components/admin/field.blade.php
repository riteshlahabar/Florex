{{--
    One form field in Cuba's form markup: a grid column holding a
    `form-label`, the control (`form-control` / `form-select`), its help text
    and its own `invalid-feedback` message.

    The project form standard: a required field is marked with a red asterisk,
    validation is per field with a field-specific message, and on failure the
    first invalid field is scrolled to and highlighted with its message inline.
    `data-invalid` is the hook that last part looks for.

    $form  the FormState of this form, on a page with several forms
    $id    the control's id when it is not the field name
    $col  Bootstrap column classes for the field inside a `row g-3`.
--}}
@props(['name', 'label' => null, 'required' => false, 'help' => null, 'col' => 'col-md-6', 'form' => null, 'id' => null])

@php
    $bag = $form ? $form->errors() : $errors;
    $hasError = $bag->has($name);
    $id ??= $name;
@endphp

<div {{ $attributes->class([$col]) }} data-invalid="{{ $hasError ? 'true' : 'false' }}">
    @if ($label)
        <label class="form-label" for="{{ $id }}">
            {{ $label }}
            @if ($required)<span class="txt-danger">*</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($help && ! $hasError)
        <div class="form-text">{{ $help }}</div>
    @endif

    @if ($hasError)
        <div class="invalid-feedback d-block" id="{{ $id }}-error" role="alert">{{ $bag->first($name) }}</div>
    @endif
</div>
