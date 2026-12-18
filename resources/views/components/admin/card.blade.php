{{--
    Cuba's card (sample_page.blade.php): `card-header` with an <h5> title and
    an `f-m-light` sub-title, then `card-body`.

    $title    card heading
    $sub      optional sub-title under the heading
    $actions  optional slot, right-aligned in the header (buttons, links)
    $bodyClass extra classes for card-body (e.g. 'p-0' for a flush table)
--}}
@props(['title' => null, 'sub' => null, 'bodyClass' => ''])

<div {{ $attributes->class(['card']) }}>
    @if ($title || $sub || isset($actions))
        <div class="card-header">
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    @if ($title)<h5>{{ $title }}</h5>@endif
                    @if ($sub)<p class="f-m-light mt-1 mb-0">{{ $sub }}</p>@endif
                </div>
                @isset($actions)
                    <div class="d-flex flex-wrap justify-content-end flex-shrink-0 gap-2 ms-auto">{{ $actions }}</div>
                @endisset
            </div>
        </div>
    @endif
    {{-- A header-only card gets no body: it would draw as an empty strip. --}}
    @if ($slot->hasActualContent())
        <div @class(['card-body', $bodyClass])>
            {{ $slot }}
        </div>
    @endif
</div>
