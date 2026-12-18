<tr wire:key="offer-{{ $row->id }}">
    <td>
        <a class="f-w-500" href="{{ route('admin.offers.collections.edit', $row) }}">{{ $row->title }}</a>
    </td>
    <td>
        {{ match ($row->selection_type->value) {
            'manual' => 'Hand-picked',
            'category' => 'Categories',
            'newest' => 'Newest flowers',
            'featured' => 'Featured flowers',
        } }}
    </td>
    <td>
        {{ \App\Support\Dates::dateTime($row->starts_at) ?? 'Now' }}
        &ndash; {{ \App\Support\Dates::dateTime($row->ends_at) ?? 'no end' }}
    </td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <x-admin.row-toggle :action="route('admin.offers.collections.toggle', $row)" id="offer-active-{{ $row->id }}" :active="$row->is_active" :name="$row->title" />
        @if ($row->ends_at !== null && $row->ends_at->isPast())
            <span class="badge badge-light-danger">Expired</span>
        @endif
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.offers.collections.edit', $row)" :name="$row->title" />
            <x-admin.row-delete :action="route('admin.offers.collections.destroy', $row)" :name="$row->title" />
        </div>
    </td>
</tr>
