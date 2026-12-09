{{--
    One form field in Cuba's form markup: a grid column holding a
    `form-label`, the control (`form-control` / `form-select`), its help text
    and its own `invalid-feedback` message.

    The project form standard: a required field is marked with a red asterisk,
    validation is per field with a field-specific message, and on failure the
    first invalid field is scrolled to and highlighted with its message inline.
    `data-invalid` is the hook that last part looks for.

    $col  Bootstrap column classes for the field inside a `row g-3`.
--}}
@props(['name', 'label' => null, 'required' => false, 'help' => null, 'col' => 'col-md-6'])

@php($hasError = $errors->has($name))

<div {{ $attributes->class([$col]) }} data-invalid="{{ $hasError ? 'true' : 'false' }}">
    @if ($label)
        <label class="form-label" for="{{ $name }}">
            {{ $label }}
            @if ($required)<span class="txt-danger">*</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($help && ! $hasError)
        <div class="form-text">{{ $help }}</div>
    @endif

    @error($name)
        <div class="invalid-feedback d-block" id="{{ $name }}-error" role="alert">{{ $message }}</div>
    @enderror
</div>
