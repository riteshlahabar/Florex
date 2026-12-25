{{-- FLOREX's social pages, from Settings > Social media. A link that is not filled in is not shown. --}}
@php
    $links = \Florex\Content\Support\SocialLinks::all();
@endphp

@if ($links !== [])
    <div class="footer-social">
        @foreach ($links as $platform => $link)
            <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="FLOREX on {{ $link['name'] }}">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @switch($platform)
                        @case('facebook')
                            <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>
                            @break
                        @case('instagram')
                            <rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>
                            @break
                        @case('youtube')
                            <rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z"/>
                            @break
                    @endswitch
                </svg>
            </a>
        @endforeach
    </div>
@endif
