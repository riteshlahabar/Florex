<tr>
    <td>{{ $row->menu->name }}</td>
    <td @if($row->parent_id !== null) style="padding-left:34px" @endif>
        @if ($row->parent_id !== null)<span class="muted">&#8627;</span>@endif
        <a href="{{ route('admin.content.menus.edit', $row) }}">{{ $row->label }}</a>
    </td>
    <td class="mono">{{ $row->url }}</td>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span></td>
    <td>
        <a href="{{ route('admin.content.menus.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.content.menus.destroy', $row) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="no">Remove</button>
        </form>
    </td>
</tr>
