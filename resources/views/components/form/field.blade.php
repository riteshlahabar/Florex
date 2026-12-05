{{--
 | Wrapper that carries a field's invalid state and its inline message.
 |
 | `data-invalid` is the single hook the form-error script looks for when it
 | scrolls to and highlights the first invalid field, so every control goes
 | through this wrapper rather than marking itself.
 --}}
@props(['name', 'label' => null, 'required' => false, 'help' => null, 'wrap' => null])

@php($hasError = $errors->has($name))

<div @class(['form-field', $wrap]) data-invalid="{{ $hasError ? 'true' : 'false' }}">
    @if ($label)
        <x-form.label :for="$name" :required="$required">{{ $label }}</x-form.label>
    @endif

    {{ $slot }}

    @if ($help && ! $hasError)
        <small class="field-help">{{ $help }}</small>
    @endif

    {{--
     | The field-specific message, inline and beside its own field.
     |
     | The id is what the control's `aria-describedby` points at, so a screen
     | reader reads the message rather than only announcing "invalid". Every
     | control component builds that attribute from the same `{name}-error`
     | shape; changing it here means changing it there.
     --}}
    @error($name)
        <small class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</small>
    @enderror
</div>
