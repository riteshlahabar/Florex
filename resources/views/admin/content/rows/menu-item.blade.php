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
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.menus.edit', $row)" :name="$row->label" />
            <x-admin.row-delete :action="route('admin.content.menus.destroy', $row)" :name="$row->label" />
        </div>
    </td>
</tr>
