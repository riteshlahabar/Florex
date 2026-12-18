<tr wire:key="pincode-{{ $row->id }}">
    <td><a href="{{ route('admin.delivery.pincodes.edit', $row) }}" class="f-w-500">{{ $row->pincode }}</a></td>
    <td>{{ $row->area_name }}</td>
    <td class="text-end text-nowrap">{{ $row->delivery_charge_paise?->format() ?? 'Default' }}</td>
    <td class="text-center">
        <div class="d-inline-block">
            <x-admin.row-toggle :action="route('admin.delivery.pincodes.toggle', $row)" id="pincode-active-{{ $row->id }}" :active="$row->is_active" :name="$row->pincode" />
        </div>
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.delivery.pincodes.edit', $row)" :name="$row->pincode" />
            <x-admin.row-delete :action="route('admin.delivery.pincodes.destroy', $row)" :name="$row->pincode" />
        </div>
    </td>
</tr>
