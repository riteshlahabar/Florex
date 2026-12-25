<tr wire:key="staff-{{ $row->id }}">
    <td><a href="{{ route('admin.delivery.staff.edit', $row) }}" class="f-w-500">{{ $row->name }}</a></td>
    <td>{{ $row->employee_code }}</td>
    <td>{{ $row->phone }}</td>
    <td>{{ $row->vehicle_details }}</td>
    <td>{{ $row->assigned_area }}</td>
    <td><span class="badge {{ $row->is_available ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_available ? 'Yes' : 'No' }}</span></td>
    <td>
        <x-admin.row-toggle :action="route('admin.delivery.staff.toggle', $row)" id="staff-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.delivery.staff.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.delivery.staff.destroy', $row)" :name="$row->name" />
        </div>
    </td>
</tr>
