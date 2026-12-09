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
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                <div>
                    @if ($title)<h5>{{ $title }}</h5>@endif
                    @if ($sub)<p class="f-m-light mt-1 mb-0">{{ $sub }}</p>@endif
                </div>
                @isset($actions)
                    <div class="d-flex flex-wrap gap-2">{{ $actions }}</div>
                @endisset
            </div>
        </div>
    @endif
    <div @class(['card-body', $bodyClass])>
        {{ $slot }}
    </div>
</div>
