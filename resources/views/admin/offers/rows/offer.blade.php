<tr>
    <td>
        <a class="f-w-500" href="{{ route('admin.offers.collections.edit', $row) }}">{{ $row->title }}</a>
        <br><code class="small">/offers/{{ $row->slug }}</code>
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
    <td class="text-nowrap">
        <a href="{{ route('admin.offers.collections.edit', $row) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <form method="POST" action="{{ route('admin.offers.collections.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
        </form>
    </td>
</tr>
