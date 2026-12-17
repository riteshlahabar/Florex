{{--
    One image upload control for a module form: current image, a preview of a
    newly chosen file before saving, replace (choose another file) and remove.

    Posts `{name}_file` (the upload) and, when the image is optional and one is
    set, `remove_{name}`. The form must use enctype="multipart/form-data".

    $current   the saved public path, or null
    $required  a required image cannot be removed, only replaced

    The preview script lives in <x-admin.scripts> and works on any
    [data-image-upload] box.
--}}
@props(['name', 'label', 'current' => null, 'required' => false, 'help' => null, 'col' => 'col-md-6'])

@php($fileField = $name.'_file')
@php($src = $current ? asset($current) : null)

<x-admin.field :name="$fileField" :label="$label" :required="$required && ! $current" :col="$col"
               :help="$help ?? 'JPG, PNG or WebP, up to 4 MB.'">
    <div class="d-flex align-items-start gap-3" data-image-upload>
        <img src="{{ $src }}" alt="" width="120" height="90" data-preview
             class="b-r-10 border object-fit-cover @if (! $src) d-none @endif">
        <div class="flex-grow-1">
            <input id="{{ $fileField }}" class="form-control" type="file" name="{{ $fileField }}"
                   accept="image/jpeg,image/png,image/webp" @if ($required && ! $current) required @endif
                   aria-invalid="{{ $errors->has($fileField) ? 'true' : 'false' }}" aria-describedby="{{ $fileField }}-error">
            @if ($current && ! $required)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="remove_{{ $name }}" name="remove_{{ $name }}" value="1" @checked(old('remove_'.$name))>
                    <label class="form-check-label" for="remove_{{ $name }}">Remove this image</label>
                </div>
            @endif
        </div>
    </div>
</x-admin.field>

