<tr>
    <td><img src="{{ asset($row->image) }}" alt="" width="120" height="48" class="rounded border object-fit-cover"></td>
    <td>
        <a class="f-w-500" href="{{ route('admin.content.banners.edit', $row) }}">{{ $row->title }}</a>
        @if ($row->subtitle)<br><small class="f-light">{{ $row->subtitle }}</small>@endif
    </td>
    <td>{{ \App\Support\Dates::dateTime($row->starts_at) ?? 'Now' }} &ndash; {{ \App\Support\Dates::dateTime($row->ends_at) ?? 'no end' }}</td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'On' : 'Off' }}</span>
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.banners.edit', $row)" :name="$row->title" />
            <form method="POST" action="{{ route('admin.content.banners.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Switch off' : 'Switch on' }}</button>
            </form>
        </div>
    </td>
</tr>
