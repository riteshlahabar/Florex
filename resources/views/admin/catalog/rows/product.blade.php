{{--
    One product.

    The price comes from GetDisplayPriceAction - the single definition of which
    variant a product quotes. A local "first variant" lookup here would be a
    third implementation of a rule the project has already had to deduplicate
    once, and the panel's number is the one staff would believe.
--}}
@php($price = app(\Florex\Catalog\Actions\GetDisplayPriceAction::class)->handle($row))

<tr wire:key="product-{{ $row->id }}">
    <td>
        <a class="f-w-500" href="{{ route('admin.catalog.products.edit', $row) }}">{{ $row->name }}</a>
        @if ($row->is_featured)
            <span class="badge badge-light-primary">Featured</span>
        @endif
    </td>
    <td><code>{{ $row->sku }}</code></td>
    <td>{{ $row->category?->fullName() ?? '—' }}</td>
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
        <x-admin.row-toggle :action="route('admin.catalog.products.toggle', $row)" id="product-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.catalog.products.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.catalog.products.destroy', $row)" :name="$row->name" />
            <form method="POST" action="{{ route('admin.catalog.products.feature', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-light">{{ $row->is_featured ? 'Unfeature' : 'Feature' }}</button>
            </form>
        </div>
    </td>
</tr>
