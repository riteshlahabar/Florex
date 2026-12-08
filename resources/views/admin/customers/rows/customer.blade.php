<tr>
    <td><a href="{{ route('admin.customers.show', $row) }}">{{ $row->name ?: 'No name yet' }}</a></td>
    <td class="mono">{{ $row->email }}</td>
    <td class="mono">{{ $row->phone ?? '—' }}</td>
    <td style="text-align:right">{{ $row->orders_count }}</td>
    <td>{{ \App\Support\Dates::dateTime($row->orders_max_placed_at) ?? '—' }}</td>
    <td>{{ \App\Support\Dates::date($row->created_at) }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Active' : 'Disabled' }}</span></td>
    <td><a href="{{ route('admin.customers.show', $row) }}" class="btn">View</a></td>
</tr>
