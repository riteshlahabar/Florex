{{--
 | Hero slider. Slides are the banners the admin picked for this section, in
 | the order they picked them; autoplay interval is section config.
 | Phones get the banner's mobile image when it has one; otherwise the desktop
 | image is cropped by the existing .hero-image CSS. The final overlay layout
 | follows the owner's HTML design when it arrives.
 --}}
@props(['section', 'banners' => []])

@if (filled($banners))
    @php($autoplayMs = (int) ($section->config['autoplay_seconds'] ?? 0) * 1000)

    <section class="hero">
        <div class="container">
            <div class="hero-frame" data-florex-slider data-autoplay-ms="{{ $autoplayMs }}">
                @foreach ($banners as $banner)
                    <div @class(['hero-slide', 'active' => $loop->first]) aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                        <div class="hero-copy">
                            @if ($banner->subtitle)
                                <span class="hero-kicker">{{ $banner->subtitle }}</span>
                            @endif
                            <h1>{{ $banner->title }}</h1>
                            @if ($banner->cta_text && $banner->cta_link)
                                <a class="primary-btn" href="{{ $banner->cta_link }}">{{ $banner->cta_text }} &nbsp; &rarr;</a>
                            @endif
                        </div>
                        <div class="hero-image">
                            {{-- A link with no button label makes the image itself the link. --}}
                            @if ($banner->cta_link && ! $banner->cta_text)<a href="{{ $banner->cta_link }}" aria-label="{{ $banner->title }}">@endif
                            <picture>
                                @if ($banner->mobile_image)
                                    <source media="(max-width: 767px)" srcset="{{ asset($banner->mobile_image) }}">
                                @endif
                                <img src="{{ asset($banner->image) }}" alt="{{ $banner->title }}" @if (! $loop->first) loading="lazy" @endif>
                            </picture>
                            @if ($banner->cta_link && ! $banner->cta_text)</a>@endif
                        </div>
                    </div>
                @endforeach

                @if (count($banners) > 1)
                    <div class="hero-dots">
                        @foreach ($banners as $banner)
                            <button type="button" @class(['active' => $loop->first])
                                aria-label="Show slide {{ $loop->iteration }}"></button>
                        @endforeach
                    </div>
                    <div class="hero-arrows">
                        <button type="button" data-slide-step="-1" aria-label="Previous slide">&lsaquo;</button>
                        <button type="button" data-slide-step="1" aria-label="Next slide">&rsaquo;</button>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endif
