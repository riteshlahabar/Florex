{{--
    One form field, with its label, its required marker and its own message.

    The project form standard, which is not per-screen discretion: a required
    field is marked with a red asterisk, validation is per field with a
    field-specific message, and on failure the first invalid field is scrolled
    to and highlighted with its message inline.

    `data-invalid` is the single hook that last part looks for - the same
    contract as the storefront's `<x-form.field>`. A control that marks itself
    instead is a control the script cannot find.
--}}
@props(['name', 'label' => null, 'required' => false, 'help' => null, 'width' => null])

@php($hasError = $errors->has($name))

<div class="field" data-invalid="{{ $hasError ? 'true' : 'false' }}" @if($width) style="flex:1 1 {{ $width }}" @endif>
    @if ($label)
        <label for="{{ $name }}">
            {{ $label }}
            @if ($required)<span class="req">*</span>@endif
        </label>
    @endif

    {{ $slot }}

    @if ($help && ! $hasError)
        <span class="sub">{{ $help }}</span>
    @endif

    {{-- Beside its own field, and pointed at by the control's aria-describedby. --}}
    @error($name)
        <span class="err" id="{{ $name }}-error" role="alert">{{ $message }}</span>
    @enderror
</div>
