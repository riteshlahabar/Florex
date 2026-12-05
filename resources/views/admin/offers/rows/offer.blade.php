<tr>
    <td>
        <a href="{{ route('admin.offers.collections.edit', $row) }}">{{ $row->title }}</a>
        <br><span class="sub mono">/offers/{{ $row->slug }}</span>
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
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Live' : 'Switched off' }}</span></td>
    <td>
        <a href="{{ route('admin.offers.collections.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.offers.collections.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
        </form>
    </td>
</tr>
