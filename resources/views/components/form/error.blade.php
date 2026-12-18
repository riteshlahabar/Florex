{{-- A field's own message. The control points at it with aria-describedby="{name}-error". --}}
@props(['name'])
@error($name)
    <small class="field-error" id="{{ $name }}-error" role="alert">{{ $message }}</small>
@enderror
