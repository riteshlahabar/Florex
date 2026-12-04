{{-- Heading, copy, one button and an optional background image, all config. --}}
@props(['section'])

@php($config = $section->config ?? [])

<section class="section">
    <div class="container">
        <div class="promo-band">
            @if (! empty($config['background_image']))
                <div class="promo-image">
                    <img src="{{ asset($config['background_image']) }}" alt="{{ $section->title }}" loading="lazy">
                </div>
            @endif

            <div class="promo-copy">
                @if ($section->subtitle)
                    <small>{{ $section->subtitle }}</small>
                @endif
                <h2>{{ $section->title }}</h2>
                @if (! empty($config['text']))
                    <p>{{ $config['text'] }}</p>
                @endif
                @if (! empty($config['button_label']) && ! empty($config['button_link']))
                    <a class="primary-btn" href="{{ $config['button_link'] }}">
                        {{ $config['button_label'] }} &nbsp; &rarr;
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
