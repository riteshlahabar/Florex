{{--
    A banner slider's own banners, one card each (banner-card): the saved
    ones, then the new ones chosen in the file input, each with its photo,
    move earlier / later, remove (x) and its own title, subtitle and button.
    Kept and new together, at least one and at most SyncSectionBannersAction::MAX.

    Posts `banners[]` (the saved ones kept, in the order shown; always one
    empty value first, so removing them all is a real submission) with
    `banner_text[id][...]`, and `banner_files[]` (the new ones, added after
    them) with `new_banner_text[n][...]`. Remove of a saved banner is a
    checkbox behind its label, so it works without a script;
    public/admin/js/home-banners.js adds moving, the dimming and the limit,
    home-banner-cards.js the new cards and banner-link-picker.js the product
    and category search.

    After a refused save the cards come back as the admin left them; a new
    one keeps its text and asks for its photo again.

    $section, $banners  from the form
--}}
@php
    $max = \Florex\Content\Actions\SyncSectionBannersAction::MAX;
    $cards = app(\Florex\Content\Support\BannerFormCards::class)->forForm($banners);
@endphp

<x-admin.field name="banner_files*" id="banner_files" label="Upload banners" :required="true" col="col-12"
               :help="'Up to '.$max.' banners, shown in this order. Choose several at once. '.\App\Support\Images\ImageStore::HELP">
    <div data-home-banners data-max="{{ $max }}">
        @if ($section)
            <input type="hidden" name="banners[]" value="">
            @if ($cards['saved'] !== [])
                <div class="d-flex flex-column gap-2 mb-2" data-saved-banners>
                    @foreach ($cards['saved'] as $card)
                        @include('admin.content.home.banner-card', ['card' => $card])
                    @endforeach
                </div>
            @endif
        @endif
        <div class="d-flex flex-column gap-2 mb-2" data-new-banners>
            @foreach ($cards['pending'] as $card)
                @include('admin.content.home.banner-card', ['card' => $card])
            @endforeach
        </div>
        <template data-new-banner-template>
            @include('admin.content.home.banner-card', ['card' => [
                'banner' => null, 'kept' => true, 'key' => 'new_banner_text.__i__', 'values' => \Florex\Content\Support\BannerFormCards::blank(),
            ]])
        </template>
        <div data-image-upload>
            <input id="banner_files" class="form-control" type="file" name="banner_files[]" multiple
                   accept="image/jpeg,image/png,image/webp"
                   aria-invalid="{{ $errors->has('banner_files*') ? 'true' : 'false' }}" aria-describedby="banner_files-error">
            <div class="d-none" data-previews></div>
        </div>
    </div>
    <x-admin.photo-again field="banner_files" />
</x-admin.field>
