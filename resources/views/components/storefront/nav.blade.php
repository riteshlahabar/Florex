{{--
 | Header navigation, from the `header` menu. The prototype's "PROJECT PAGES"
 | mega-menu was navigation scaffolding for a clickable demo and is not
 | carried over - see docs/04-storefront/design-source.md.
 |
 | Items arrive resolved from the view; this component never queries.
 --}}
@props(['items' => null])

@if (filled($items))
    <nav class="navbar">
        <div class="container nav-row">
            @foreach ($items as $item)
                <a href="{{ $item->url }}" @class(['active' => request()->fullUrlIs(url($item->url))])>
                    {{ $item->label }}
                </a>
            @endforeach
        </div>
    </nav>
@endif
