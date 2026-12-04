{{--
 | Wrapper that carries a field's invalid state and its inline message.
 |
 | `data-invalid` is the single hook the form-error script looks for when it
 | scrolls to and highlights the first invalid field, so every control goes
 | through this wrapper rather than marking itself.
 --}}
@props(['name', 'label' => null, 'required' => false, 'help' => null])

@php($hasError = $errors->has($name))

<div class="form-field" data-invalid="{{ $hasError ? 'true' : 'false' }}">
    @if ($label)
        <x-form.label :for="$name" :required="$required">{{ $label }}</x-form.label>
    @endif

    {{ $slot }}

    @if ($help && ! $hasError)
        <small class="field-help">{{ $help }}</small>
    @endif

    {{-- The field-specific message, inline and beside its own field. --}}
    @error($name)
        <small class="field-error" role="alert">{{ $message }}</small>
    @enderror
</div>
