{{--
    Cuba's dashboard stat card (dashboards/index.blade.php `widget-1`): a tinted
    round icon with Cuba's half-circle, the figure as <h4>, the label in f-light,
    and under it a link to the screen that acts on the figure, or a note.

    $tone  primary | secondary | success | warning (the four Cuba ring tones)
    $icon  an id in Cuba's icon sprite (c-revenue, c-customer, c-profit, c-invoice ...)
    $href  optional: the screen that acts on the figure
    $note  optional: context under the figure (e.g. a money total)
    slot   optional: links to the parts of the figure, in place of $href
--}}
@props(['label', 'value', 'note' => null, 'tone' => 'primary', 'icon' => 'c-invoice', 'href' => null, 'action' => 'View'])

@php($sprite = asset('admin/cuba/svg/icon-sprite.svg'))

<div class="card widget-1 h-100 mb-0">
    <div class="card-body">
        <div class="widget-content">
            <div class="widget-round {{ $tone }}">
                <div class="bg-round">
                    <svg aria-hidden="true"><use href="{{ $sprite }}#{{ $icon }}"></use></svg>
                    <svg class="half-circle svg-fill" aria-hidden="true"><use href="{{ $sprite }}#halfcircle"></use></svg>
                </div>
            </div>
            <div class="min-w-0">
                <h4 class="mb-1">{{ $value }}</h4>
                <span class="f-light d-block">{{ $label }}</span>
                @if ($note)
                    <span class="f-w-500 d-block mt-1 txt-{{ $tone }}">{{ $note }}</span>
                @endif
                @if ($href)
                    <a href="{{ $href }}" class="f-w-500 stretched-link d-inline-flex align-items-center mt-1 txt-{{ $tone }}">
                        {{ $action }}<i data-feather="arrow-right" class="ms-1" style="width:14px;height:14px"></i>
                    </a>
                @endif
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
