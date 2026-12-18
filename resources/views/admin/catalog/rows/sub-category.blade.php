{{-- One sub-category. --}}
<tr wire:key="sub-category-{{ $row->id }}">
    <td><a class="f-w-500" href="{{ route('admin.catalog.sub-categories.edit', $row) }}">{{ $row->name }}</a></td>
    <td>{{ $row->parent_name }}</td>
    <td class="text-end">{{ $row->products_count }}</td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <x-admin.row-toggle :action="route('admin.catalog.sub-categories.toggle', $row)" id="sub-category-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.catalog.sub-categories.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.catalog.sub-categories.destroy', $row)" :name="$row->name" />
        </div>
    </td>
</tr>
