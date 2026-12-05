<tr>
    <td class="mono">{{ $row->key }}</td>
    <td>{{ $row->group }}</td>
    <td>{{ \Illuminate\Support\Str::limit((string) $row->value, 90) }}</td>
    <td><a href="{{ route('admin.content.settings.edit', $row->group) }}" class="btn">Edit group</a></td>
</tr>
