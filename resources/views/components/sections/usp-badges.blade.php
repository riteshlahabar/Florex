{{--
 | Icon-and-label repeater. Each badge is an admin-editable config entry.
 |
 | Icons are named in config (flower, clock, pin, lock) rather than stored as
 | glyphs, so the admin form offers a fixed choice and a typo cannot put a
 | broken character on the homepage. An unknown name falls back to the flower.
 --}}
@props(['section'])

@php
    $badges = $section->config['badges'] ?? [];

    $glyphs = [
        'flower' => '✿',
        'clock' => '◷',
        'pin' => '⌖',
        'lock' => '♧',
    ];
@endphp

@if (filled($badges))
    <section class="benefits">
        <div class="container benefit-grid">
            @foreach ($badges as $badge)
                <div class="benefit">
                    <div class="benefit-icon" aria-hidden="true">{{ $glyphs[$badge['icon'] ?? ''] ?? $glyphs['flower'] }}</div>
                    <div>
                        <b>{{ $badge['label'] ?? '' }}</b>
                        <small>{{ $badge['text'] ?? '' }}</small>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
