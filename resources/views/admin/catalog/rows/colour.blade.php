{{-- One colour. The swatch stands in for the hex code, which stays in the backend. --}}
<tr wire:key="colour-{{ $row->id }}">
    <td><span class="d-inline-block rounded border align-middle" style="width:28px;height:28px;background:{{ $row->hex }}"></span></td>
    <td><a class="f-w-500" href="{{ route('admin.catalog.colours.edit', $row) }}">{{ $row->name }}</a></td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <x-admin.row-toggle :action="route('admin.catalog.colours.toggle', $row)" id="colour-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.catalog.colours.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.catalog.colours.destroy', $row)" :name="$row->name" />
        </div>
    </td>
</tr>
