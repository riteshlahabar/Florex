<tr>
    <td>{{ $row->menu->name }}</td>
    <td @class(['ps-5' => $row->parent_id !== null])>
        @if ($row->parent_id !== null)<span class="f-light">&#8627;</span>@endif
        <a class="f-w-500" href="{{ route('admin.content.menus.edit', $row) }}">{{ $row->label }}</a>
    </td>
    <td><code>{{ $row->url }}</code></td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span>
    </td>
    <td class="text-nowrap">
        <a href="{{ route('admin.content.menus.edit', $row) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <form method="POST" action="{{ route('admin.content.menus.destroy', $row) }}" class="d-inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
        </form>
    </td>
</tr>
