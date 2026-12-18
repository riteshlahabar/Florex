{{--
    A banner card's optional phone image (included by banner-card, which
    gives $banner, $values, $key, $id, $name and $invalid): the current one
    as a small preview, a file input, and "Remove mobile image" for a saved
    one. Posted inside the card's own `banner_text[id]` / `new_banner_text[n]`,
    so it stays with its card when cards are moved or renumbered.
    image-upload.js previews and reduces the chosen file. Validated by
    HomeSectionBannerMobileRules.
--}}
@php
    $mobile = $banner?->mobile_image;
    $mobileAgain = $errors->any() && in_array(preg_replace('/\.__i__$/', '', $key), session('mobile_photos_again', []), true);
@endphp

<x-admin.field :name="$key.'.mobile_image'" :id="$id.'-mobile_image'" label="Mobile image (optional)" col="col-12"
               :help="'Portrait, best at 800 × 1000 px. '.\App\Support\Images\ImageStore::HELP">
    <div class="d-flex align-items-start gap-3" data-image-upload>
        <img src="{{ $mobile ? asset($mobile) : '' }}" alt="Mobile image" width="48" height="60" data-preview
             class="b-r-10 border object-fit-cover @if (! $mobile) d-none @endif">
        <div class="flex-grow-1">
            <input id="{{ $id }}-mobile_image" class="form-control" type="file" name="{{ $name('mobile_image') }}"
                   accept="image/jpeg,image/png,image/webp"
                   aria-invalid="{{ $invalid('mobile_image') }}" aria-describedby="{{ $id }}-mobile_image-error">
            @if ($mobileAgain)
                <div class="form-text txt-warning" data-photo-again>Please choose this mobile image again.</div>
            @endif
            @if ($mobile)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" id="{{ $id }}-remove_mobile_image" name="{{ $name('remove_mobile_image') }}"
                           value="1" @checked(filled($values['remove_mobile_image'] ?? null))>
                    <label class="form-check-label" for="{{ $id }}-remove_mobile_image">Remove mobile image</label>
                </div>
            @endif
        </div>
    </div>
</x-admin.field>
