{{-- One top-level category. --}}
<tr wire:key="category-{{ $row->id }}">
    <td><a class="f-w-500" href="{{ route('admin.catalog.categories.edit', $row) }}">{{ $row->name }}</a></td>
    <td class="text-end">{{ $row->products_count }}</td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <span class="badge {{ $row->show_in_menu ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->show_in_menu ? 'Shown' : 'Hidden' }}
        </span>
    </td>
    <td>
        <x-admin.row-toggle :action="route('admin.catalog.categories.toggle', $row)" id="category-active-{{ $row->id }}" :active="$row->is_active" :name="$row->name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.catalog.categories.edit', $row)" :name="$row->name" />
            <x-admin.row-delete :action="route('admin.catalog.categories.destroy', $row)" :name="$row->name" />
        </div>
    </td>
</tr>
