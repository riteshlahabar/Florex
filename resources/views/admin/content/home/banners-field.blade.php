{{--
    A banner slider's own banners: the saved ones, each with move earlier /
    later and remove (x), and a file input that takes several new ones at
    once, previewed before saving. Kept and new together, at least one and at
    most SyncSectionBannersAction::MAX. Same approach as the variant photos.

    Posts `banners[]` (the saved ones kept, in the order shown; always one
    empty value first, so removing them all is a real submission) and
    `banner_files[]` (the new ones, added after them). Remove is a checkbox
    behind its label, so it works without a script; public/admin/js/home-banners.js
    adds moving, the dimming and the limit.

    $section, $banners  from the form
--}}
@php
    $max = \Florex\Content\Actions\SyncSectionBannersAction::MAX;
    $typed = old('banners');

    // After a refused save: the order and removals as the admin left them.
    if (is_array($typed)) {
        $order = array_values(array_map('intval', array_filter($typed, 'is_numeric')));
        $tiles = $banners->sortBy(fn ($banner) => in_array($banner->id, $order, true) ? array_search($banner->id, $order, true) : PHP_INT_MAX)
            ->map(fn ($banner) => [$banner, in_array($banner->id, $order, true)])->values();
    } else {
        $tiles = $banners->map(fn ($banner) => [$banner, true])->values();
    }
@endphp

<x-admin.field name="banner_files*" id="banner_files" label="Upload banners" :required="true" col="col-12"
               :help="'Up to '.$max.' banners, shown in this order. Choose several at once. '.\App\Support\Images\ImageStore::HELP">
    <div data-home-banners data-max="{{ $max }}">
        @if ($section)
            <input type="hidden" name="banners[]" value="">
            @if ($tiles->isNotEmpty())
                <div class="d-flex flex-wrap gap-2 mb-2">
                    @foreach ($tiles as [$banner, $kept])
                        @php($keepId = 'banner-keep-'.$banner->id)
                        <div @class(['border b-r-10 p-1 text-center', 'opacity-25' => ! $kept]) style="width: 168px" data-saved-banner>
                            <img src="{{ asset($banner->image) }}" alt="Banner {{ $loop->iteration }}" width="158" height="70" class="b-r-10 object-fit-cover">
                            <input type="checkbox" class="visually-hidden" id="{{ $keepId }}" name="banners[]" value="{{ $banner->id }}" @checked($kept) data-banner-keep>
                            <div class="d-flex justify-content-center gap-1 mt-1">
                                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-banner-move="-1" aria-label="Move earlier" hidden>&larr;</button>
                                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-banner-move="1" aria-label="Move later" hidden>&rarr;</button>
                                <label for="{{ $keepId }}" class="btn btn-sm btn-outline-danger px-2 py-0 mb-0" title="Remove (click again to keep)" aria-label="Remove this banner">&times;</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
        <div data-image-upload>
            <input id="banner_files" class="form-control" type="file" name="banner_files[]" multiple
                   accept="image/jpeg,image/png,image/webp"
                   aria-invalid="{{ $errors->has('banner_files*') ? 'true' : 'false' }}" aria-describedby="banner_files-error">
            <div class="d-flex flex-wrap gap-2 mt-2" data-previews></div>
        </div>
    </div>
    <x-admin.photo-again field="banner_files" />
</x-admin.field>
