{{--
 | The inside of the product gallery: main photo and thumbnails, in the
 | prototype's markup. Phones get their own main photo and thumbnails when
 | the gallery has them; the swap is CSS only, so it works without JS.
 --}}
@props(['gallery'])

@php
    $main = $gallery->desktop->first();
    $phoneMain = $gallery->phone->first();
    $rows = $gallery->isSameOnPhones()
        ? ['' => $gallery->desktop]
        : ['gallery-desktop' => $gallery->desktop, 'gallery-phone' => $gallery->phone];
@endphp

<div class="gallery-main">
    @if ($main)
        {{-- Phones see their own main photo until a thumbnail is chosen (gallery.js drops the <source>). --}}
        <picture>
            @if ($phoneMain['path'] !== $main['path'])
                <source data-gallery-mobile media="(max-width: 767px)" srcset="{{ asset($phoneMain['path']) }}">
            @endif
            <img data-gallery-main src="{{ asset($main['path']) }}" alt="{{ $main['alt'] }}">
        </picture>
    @endif
</div>
@foreach ($rows as $device => $photos)
    @if ($photos->count() > 1)
        <div class="gallery-thumbs {{ $device }}">
            @foreach ($photos as $photo)
                <button type="button" @class(['gallery-thumb', 'active' => $loop->first])
                    data-src="{{ asset($photo['path']) }}" data-alt="{{ $photo['alt'] }}"
                    aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-label="Show image {{ $loop->iteration }}">
                    <img src="{{ asset($photo['path']) }}" alt="" loading="lazy">
                </button>
            @endforeach
        </div>
    @endif
@endforeach
