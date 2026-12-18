{{--
 | Hero slider. Slides are the banners uploaded in this section, in the
 | admin's order; each shows the section's title and subtitle unless the
 | banner carries its own (banners moved in from the old Banners screen).
 | Autoplay is the section's `seconds_per_slide`; hero-slider.js holds it
 | still for anyone who prefers reduced motion.
 | Phones get the banner's mobile image when it has one; otherwise the desktop
 | image is cropped by the existing .hero-image CSS.
 --}}
@props(['section', 'banners' => []])

@if (filled($banners))
    @php
        $seconds = (int) ($section->config['seconds_per_slide'] ?? \Florex\Content\Support\HomeSectionFields::DEFAULT_SECONDS);
        $autoplayMs = max(\Florex\Content\Support\HomeSectionFields::MIN_SECONDS, min(\Florex\Content\Support\HomeSectionFields::MAX_SECONDS, $seconds)) * 1000;
    @endphp

    <section class="hero">
        <div class="container">
            <div class="hero-frame" data-florex-slider data-autoplay-ms="{{ $autoplayMs }}">
                @foreach ($banners as $banner)
                    @php
                        $title = $banner->title ?: $section->title;
                        $subtitle = $banner->subtitle ?: $section->subtitle;
                    @endphp
                    <div @class(['hero-slide', 'active' => $loop->first]) aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                        <div class="hero-copy">
                            {{-- The subtitle is a sentence, so it reads under the title in the
                                 prototype's paragraph style, not as the small uppercase kicker. --}}
                            @if ($title)
                                <h1>{{ $title }}</h1>
                            @endif
                            @if ($subtitle)
                                <p>{{ $subtitle }}</p>
                            @endif
                            @if ($banner->cta_text && $banner->cta_link)
                                <a class="primary-btn" href="{{ $banner->cta_link }}">{{ $banner->cta_text }} &nbsp; &rarr;</a>
                            @endif
                        </div>
                        <div class="hero-image">
                            {{-- A link with no button label makes the image itself the link. --}}
                            @if ($banner->cta_link && ! $banner->cta_text)<a href="{{ $banner->cta_link }}" aria-label="{{ $title }}">@endif
                            <picture>
                                @if ($banner->mobile_image)
                                    <source media="(max-width: 767px)" srcset="{{ asset($banner->mobile_image) }}">
                                @endif
                                <img src="{{ asset($banner->image) }}" alt="{{ $title ?? 'Banner '.$loop->iteration }}" @if (! $loop->first) loading="lazy" @endif>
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
