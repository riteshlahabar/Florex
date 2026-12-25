<tr wire:key="admin-user-{{ $row->id }}">
    <td><a href="{{ route('admin.system.users.edit', $row) }}" class="f-w-500">{{ $row->name }}</a></td>
    <td>{{ $row->email }}</td>
    <td>{{ $row->role->label() }}</td>
    <td>{{ \App\Support\Dates::dateTime($row->last_login_at) ?? 'Never' }}</td>
    <td>
        <x-admin.row-toggle :action="route('admin.system.users.toggle', $row)" id="admin-user-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.system.users.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.system.users.destroy', $row)" :name="$row->name" />
        </div>
    </td>
</tr>
