<tr>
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
    <td><span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Live' : 'Switched off' }}</span></td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.offers.collections.edit', $row)" :name="$row->title" />
            <form method="POST" action="{{ route('admin.offers.collections.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
            </form>
        </div>
    </td>
</tr>
