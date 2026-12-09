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
        <a class="f-w-500" href="{{ route('admin.catalog.products.edit', $row) }}">{{ $row->name }}</a>
        @if ($row->is_featured)
            <span class="badge badge-light-primary">Featured</span>
        @endif
        <br><small class="f-light font-monospace">{{ $row->slug }}</small>
    </td>
    <td><code>{{ $row->sku }}</code></td>
    <td>{{ $row->category?->name ?? '—' }}</td>
    <td class="text-end">
        @if ($price === null)
            {{-- Unbuyable, and the shop says nothing about it. --}}
            <span class="badge badge-light-warning">No live price</span>
        @else
            {{ $price->price->format() }}
            @if ($price->hasDiscount())
                <br><small class="f-light">{{ $price->mrp->format() }} &middot; {{ $price->discountPercent }}% off</small>
            @endif
        @endif
    </td>
    <td class="text-end">
        @if ($row->rating_count > 0)
            {{ number_format((float) $row->rating_avg, 1) }}
            <br><small class="f-light">{{ $row->rating_count }} {{ Str::plural('review', $row->rating_count) }}</small>
        @else
            <span class="f-light">—</span>
        @endif
    </td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->is_active ? 'Live' : 'Switched off' }}
        </span>
    </td>
    <td class="text-nowrap">
        <a href="{{ route('admin.catalog.products.edit', $row) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <form method="POST" action="{{ route('admin.catalog.products.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
        <form method="POST" action="{{ route('admin.catalog.products.feature', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-light">{{ $row->is_featured ? 'Unfeature' : 'Feature' }}</button>
        </form>
    </td>
</tr>
