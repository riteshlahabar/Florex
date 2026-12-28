<tr>
    <td><a class="f-w-500" href="{{ route('admin.customers.show', $row) }}">{{ $row->name ?: 'No name yet' }}</a></td>
    <td><code>{{ $row->email }}</code></td>
    <td><code>{{ $row->phone ?? '—' }}</code></td>
    <td class="text-end">{{ $row->orders_count }}</td>
    <td>{{ \App\Support\Dates::dateTime($row->orders_max_placed_at) ?? '—' }}</td>
    <td>{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td>@if ($row->isDeleted()) — @else<span class="badge {{ $row->approval_status->badge() }}">{{ $row->approval_status->label() }}</span>@endif</td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->isDeleted() ? 'Deleted' : ($row->is_active ? 'Active' : 'Disabled') }}
        </span>
    </td>
    <td class="text-nowrap"><a href="{{ route('admin.customers.show', $row) }}" class="btn btn-sm btn-outline-primary">View</a></td>
</tr>
