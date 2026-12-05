{{--
    One product.

    The price comes from GetDisplayPriceAction - the single definition of which
    variant a product quotes. A local "first variant" lookup here would be a
    third implementation of a rule the project has already had to deduplicate
    once, and the panel's number is the one staff would believe.
--}}
@php($price = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->handle($row))

<tr>
    <td>
        <a href="{{ route('admin.catalog.products.edit', $row) }}">{{ $row->name }}</a>
        @if ($row->is_featured)
            <span class="pill">Featured</span>
        @endif
        <br><span class="sub mono">{{ $row->slug }}</span>
    </td>
    <td class="mono">{{ $row->sku }}</td>
    <td>{{ $row->category?->name ?? '—' }}</td>
    <td style="text-align:right">
        @if ($price === null)
            {{-- Unbuyable, and the shop says nothing about it. --}}
            <span class="pill wait">No live price</span>
        @else
            {{ $price->price->format() }}
            @if ($price->hasDiscount())
                <br><span class="sub">{{ $price->mrp->format() }} &middot; {{ $price->discountPercent }}% off</span>
            @endif
        @endif
    </td>
    <td style="text-align:right">
        @if ($row->rating_count > 0)
            {{ number_format((float) $row->rating_avg, 1) }}
            <br><span class="sub">{{ $row->rating_count }} {{ Str::plural('review', $row->rating_count) }}</span>
        @else
            <span class="muted">—</span>
        @endif
    </td>
    <td>
        <span class="pill {{ $row->is_active ? 'on' : 'off' }}">
            {{ $row->is_active ? 'Live' : 'Switched off' }}
        </span>
    </td>
    <td style="min-width:210px">
        <a href="{{ route('admin.catalog.products.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.catalog.products.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
        <form method="POST" action="{{ route('admin.catalog.products.feature', $row) }}" class="inline">
            @csrf
            <button type="submit">{{ $row->is_featured ? 'Unfeature' : 'Feature' }}</button>
        </form>
    </td>
</tr>
