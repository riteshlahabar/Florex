{{--
    One banner of the banner slider form: its photo with move earlier / later
    and remove, and its own title, subtitle and button (text + where it goes:
    a product, a category or another page), and its optional mobile image
    (banner-mobile-field). A saved banner posts
    `banner_text[id][...]` and keeps its `banners[]` checkbox; a new one posts
    `new_banner_text[n][...]` with the n-th chosen file (home-banner-cards.js
    numbers them). Validated by HomeSectionBannerTextRules.

    $card  ['banner' => Banner|null, 'kept' => bool, 'key' => 'banner_text.5' | 'new_banner_text.0', 'values' => [...]]
--}}
@php
    $banner = $card['banner'];
    $values = $card['values'];
    $key = $card['key'];
    $isNew = $banner === null;
    $id = ($isNew ? 'nb-' : 'bt-').explode('.', $key)[1];
    $name = fn (string $field): string => preg_replace('/\.([^.]+)/', '[$1]', $key).'['.$field.']';
    $invalid = fn (string $field): string => $errors->has("{$key}.{$field}") ? 'true' : 'false';
    $linkTo = in_array($values['link_to'] ?? null, ['product', 'category', 'other'], true) ? $values['link_to'] : 'product';
    $searchUrl = route('admin.content.home.link-targets');
@endphp

<div @class(['border b-r-10 p-3 w-100', 'opacity-50' => ! $card['kept']]) {{ $isNew ? 'data-new-banner' : 'data-saved-banner' }}>
    <div class="row g-3">
        <div class="col-md-3 text-center">
            @if ($isNew)
                <div class="ratio ratio-21x9 b-r-10 bg-light border" data-new-banner-photo>
                    <div class="d-flex align-items-center justify-content-center small txt-warning px-2" data-photo-again>Please choose this banner again.</div>
                </div>
            @else
                <img src="{{ asset($banner->image) }}" alt="Banner" class="b-r-10 object-fit-cover w-100" style="aspect-ratio: 21 / 9">
                <input type="checkbox" class="visually-hidden" id="{{ $id }}-keep" name="banners[]" value="{{ $banner->id }}" @checked($card['kept']) data-banner-keep>
            @endif
            <div class="d-flex justify-content-center gap-1 mt-2">
                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-banner-move="-1" aria-label="Move earlier" hidden>&larr;</button>
                <button type="button" class="btn btn-sm btn-light px-2 py-0" data-banner-move="1" aria-label="Move later" hidden>&rarr;</button>
                @if ($isNew)
                    <button type="button" class="btn btn-sm btn-outline-danger px-2 py-0" data-new-banner-remove aria-label="Remove this banner">&times;</button>
                @else
                    <label for="{{ $id }}-keep" class="btn btn-sm btn-outline-danger px-2 py-0 mb-0" title="Remove (click again to keep)" aria-label="Remove this banner">&times;</label>
                @endif
            </div>
        </div>

        <div class="col-md-9">
            <div class="row g-2">
                <x-admin.field :name="$key.'.title'" :id="$id.'-title'" label="Title" col="col-md-6">
                    <input id="{{ $id }}-title" class="form-control" name="{{ $name('title') }}" value="{{ $values['title'] }}" maxlength="255"
                           aria-invalid="{{ $invalid('title') }}" aria-describedby="{{ $id }}-title-error">
                </x-admin.field>
                <x-admin.field :name="$key.'.subtitle'" :id="$id.'-subtitle'" label="Subtitle" col="col-md-6">
                    <input id="{{ $id }}-subtitle" class="form-control" name="{{ $name('subtitle') }}" value="{{ $values['subtitle'] }}" maxlength="255"
                           aria-invalid="{{ $invalid('subtitle') }}" aria-describedby="{{ $id }}-subtitle-error">
                </x-admin.field>
                <x-admin.field :name="$key.'.cta_text'" :id="$id.'-cta_text'" label="Button text" col="col-md-6">
                    <input id="{{ $id }}-cta_text" class="form-control" name="{{ $name('cta_text') }}" value="{{ $values['cta_text'] }}" maxlength="60"
                           aria-invalid="{{ $invalid('cta_text') }}" aria-describedby="{{ $id }}-cta_text-error">
                </x-admin.field>
                <x-admin.field :name="$key.'.link_to'" :id="$id.'-link_to'" label="Button opens" col="col-md-6">
                    <select id="{{ $id }}-link_to" class="form-select" name="{{ $name('link_to') }}" data-link-to
                            aria-invalid="{{ $invalid('link_to') }}" aria-describedby="{{ $id }}-link_to-error">
                        <option value="product" @selected($linkTo === 'product')>A product</option>
                        <option value="category" @selected($linkTo === 'category')>A category</option>
                        <option value="other" @selected($linkTo === 'other')>Another page</option>
                    </select>
                </x-admin.field>

                @foreach (['product' => ['Product', 'Search by name or SKU'], 'category' => ['Category', 'Search by name']] as $type => [$label, $hint])
                    <x-admin.field :name="$key.'.'.$type.'_id'" :id="$id.'-'.$type" :label="$label" col="col-md-6 offset-md-6"
                                   data-link-target="{{ $type }}" :hidden="$linkTo !== $type">
                        <div class="position-relative" data-link-picker data-url="{{ $searchUrl }}?type={{ $type }}">
                            <input type="hidden" name="{{ $name($type.'_id') }}" value="{{ $values[$type.'_id'] }}" data-picker-value>
                            <input type="search" id="{{ $id }}-{{ $type }}" class="form-control" value="{{ $values[$type.'_label'] }}"
                                   placeholder="{{ $hint }}" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"
                                   aria-controls="{{ $id }}-{{ $type }}-list" data-picker-search
                                   aria-invalid="{{ $invalid($type.'_id') }}" aria-describedby="{{ $id }}-{{ $type }}-error">
                            <div id="{{ $id }}-{{ $type }}-list" class="list-group position-absolute w-100 shadow-sm overflow-auto"
                                 style="z-index: 20; max-height: 240px" role="listbox" hidden data-picker-list></div>
                        </div>
                    </x-admin.field>
                @endforeach
                <x-admin.field :name="$key.'.cta_link'" :id="$id.'-cta_link'" label="Link" col="col-md-6 offset-md-6"
                               data-link-target="other" :hidden="$linkTo !== 'other'">
                    <input id="{{ $id }}-cta_link" class="form-control" name="{{ $name('cta_link') }}" value="{{ $values['cta_link'] }}" maxlength="255" placeholder="/shop"
                           aria-invalid="{{ $invalid('cta_link') }}" aria-describedby="{{ $id }}-cta_link-error">
                </x-admin.field>
                @include('admin.content.home.banner-mobile-field')
            </div>
        </div>
    </div>
</div>
