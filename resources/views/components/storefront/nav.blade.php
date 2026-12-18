{{--
 | Header navigation, from the `header` menu. The prototype's "PROJECT PAGES"
 | mega-menu was navigation scaffolding for a clickable demo and is not
 | carried over - see docs/04-storefront/design-source.md.
 |
 | Items arrive resolved from the view; this component never queries.
 --}}
@props(['items' => null])

@if (filled($items))
    @php($activeKey = \Florex\Content\Support\ActiveMenuItem::key($items, request()->getPathInfo(), request()->getHost()))
    <nav class="navbar">
        <div class="container nav-row">
            @foreach ($items as $key => $item)
                <a href="{{ $item->url }}" @class(['nav-link', 'active' => $key === $activeKey]) @if ($key === $activeKey) aria-current="page" @endif>
                    @if ($item->icon !== null)
                        <x-storefront.menu-icon :name="$item->icon->value" />
                    @endif
                    {{ $item->label }}
                </a>
            @endforeach
        </div>
    </nav>
@endif
