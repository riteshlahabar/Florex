{{--
    A variant's photos, inside its row of the product form: the saved ones,
    each with move earlier / later and remove (x), and a file input that takes
    several new ones at once, previewed before saving. Kept and new together,
    at most SyncVariantPhotosAction::MAX.

    Posts `variants[k][photos][]` (the saved photos kept, in the order shown;
    always one empty value first, so removing them all is a real submission)
    and `variants[k][image_files][]` (the new ones, added after them).
    Remove is a checkbox behind its label, so it works without a script;
    public/admin/js/variant-photos.js adds moving, the dimming and the limit.

    $row, $id, $name, $form, $variant  from variant-fields
--}}
@php
    $max = \Florex\Catalog\Actions\SyncVariantPhotosAction::MAX;
    $saved = $variant?->images ?? collect();
    $typed = $form->old($row.'.photos');

    // After a refused save: the order and removals as the admin left them.
    if (is_array($typed)) {
        $order = array_values(array_map('intval', array_filter($typed, 'is_numeric')));
        $photos = $saved->sortBy(fn ($photo) => in_array($photo->id, $order, true) ? array_search($photo->id, $order, true) : PHP_INT_MAX)
            ->map(fn ($photo) => [$photo, in_array($photo->id, $order, true)])->values();
    } else {
        $photos = $saved->map(fn ($photo) => [$photo, true])->values();
    }
    $fileField = $row.'.image_files';
@endphp

<x-admin.field :form="$form" :name="$fileField.'*'" :id="$id('image_files')" label="Photos"
               :help="'Up to '.$max.'. The first is shown on the variant\'s option. '.\App\Support\Images\ImageStore::HELP">
    <div data-variant-photos data-max="{{ $max }}">
        @if ($variant)
            <input type="hidden" name="{{ $name('photos') }}[]" value="">
            @if ($photos->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-2" data-saved-photos>
                    @foreach ($photos as [$photo, $kept])
                        @php($keepId = $id('photo-'.$photo->id))
                        <div @class(['border b-r-10 p-1 text-center', 'opacity-25' => ! $kept]) style="width: 98px" data-saved-photo>
                            <img src="{{ asset($photo->path) }}" alt="Photo {{ $loop->iteration }}" width="88" height="88" class="b-r-10 object-fit-cover">
                            <input type="checkbox" class="visually-hidden" id="{{ $keepId }}" name="{{ $name('photos') }}[]" value="{{ $photo->id }}" @checked($kept) data-photo-keep>
                            <div class="d-flex justify-content-center gap-1 mt-1">
                                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-photo-move="-1" aria-label="Move earlier" hidden>&larr;</button>
                                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-photo-move="1" aria-label="Move later" hidden>&rarr;</button>
                                <label for="{{ $keepId }}" class="btn btn-sm btn-outline-danger px-2 py-0 mb-0" title="Remove (click again to keep)" aria-label="Remove this photo">&times;</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        <div data-image-upload>
            <input id="{{ $id('image_files') }}" class="form-control" type="file" name="{{ $name('image_files') }}[]" multiple
                   accept="image/jpeg,image/png,image/webp"
                   aria-invalid="{{ $form->hasError($fileField.'*') ? 'true' : 'false' }}" aria-describedby="{{ $id('image_files') }}-error">
            <div class="d-flex flex-wrap gap-2 mt-2" data-previews></div>
        </div>
    </div>
    <x-admin.photo-again :field="$fileField" />
</x-admin.field>
