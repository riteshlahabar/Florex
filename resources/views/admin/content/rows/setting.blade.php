<tr>
    <td><code>{{ $row->key }}</code></td>
    <td>{{ $row->group }}</td>
    <td>{{ \Illuminate\Support\Str::limit($row->displayValue(), 90) }}</td>
    <td class="text-nowrap"><a href="{{ route('admin.content.settings.edit', $row->group) }}" class="btn btn-sm btn-outline-primary">Edit group</a></td>
</tr>
