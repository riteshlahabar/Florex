{{--
    One image upload control for a module form: current image, a preview of a
    newly chosen file before saving, replace (choose another file) and remove.

    Posts `{name}_file` (the upload) and, when the image is optional and one is
    set, `remove_{name}`. The form must use enctype="multipart/form-data".

    $current   the saved public path, or null
    $required  a required image cannot be removed, only replaced
    $row       one row of several, e.g. `variants.0`: posts
               `variants[0][{name}_file]` and `variants[0][remove_{name}]`

    The preview, and reducing a large photo to under 2 MB before it is sent,
    live in public/admin/js/image-upload.js, which handles every image input in
    the panel. A [data-image-upload] box gives it the preview to update.
--}}
@props(['name', 'label', 'current' => null, 'required' => false, 'help' => null, 'col' => 'col-md-6', 'form' => null, 'row' => null])

@php
    $prefix = $row === null ? '' : $row.'.';
    $fileField = $prefix.$name.'_file';
    $removeField = $prefix.'remove_'.$name;
    $id = str_replace('.', '-', $fileField);
    $removeId = str_replace('.', '-', $removeField);
    // variants.0.image_file is posted as variants[0][image_file].
    $inputName = fn (string $field): string => preg_replace('/\.([^.]+)/', '[$1]', $field);
@endphp
@php($src = $current ? asset($current) : null)

<x-admin.field :name="$fileField" :id="$id" :form="$form" :label="$label" :required="$required && ! $current" :col="$col"
               :help="$help ?? \App\Support\Images\ImageStore::HELP">
    <div class="d-flex align-items-start gap-3" data-image-upload>
        <img src="{{ $src }}" alt="" width="120" height="90" data-preview
             class="b-r-10 border object-fit-cover @if (! $src) d-none @endif">
        <div class="flex-grow-1">
            <input id="{{ $id }}" class="form-control" type="file" name="{{ $inputName($fileField) }}"
                   accept="image/jpeg,image/png,image/webp" @if ($required && ! $current) required @endif
                   aria-invalid="{{ ($form ? $form->hasError($fileField) : $errors->has($fileField)) ? 'true' : 'false' }}" aria-describedby="{{ $id }}-error">
            @if ($current && ! $required)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="{{ $removeId }}" name="{{ $inputName($removeField) }}" value="1" @checked($form ? $form->old($removeField) : old($removeField))>
                    <label class="form-check-label" for="{{ $removeId }}">Remove this image</label>
                </div>
            @endif
        </div>
    </div>
    <x-admin.photo-again :field="$fileField" />
</x-admin.field>

