{{--
    One category.

    The indent is the tree: the repository's default order puts a parent
    immediately before its own children, so one level of padding reads as the
    hierarchy without a nested table. Sorting by a column flattens the order on
    purpose, and the indent then just marks which rows are children.
--}}
<tr>
    <td @class(['ps-5' => $row->parent_id !== null])>
        @if ($row->parent_id !== null)
            <span class="f-light">&#8627;</span>
        @endif
        <a class="f-w-500" href="{{ route('admin.catalog.categories.edit', $row) }}">{{ $row->name }}</a>
        @if ($row->parent !== null)
            <br><small class="f-light">under {{ $row->parent->name }}</small>
        @endif
    </td>
    <td><code>{{ $row->slug }}</code></td>
    <td class="text-end">{{ $row->products_count }}</td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>
        <span class="badge {{ $row->show_in_menu ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->show_in_menu ? 'Shown' : 'Hidden' }}
        </span>
    </td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->is_active ? 'Live' : 'Switched off' }}
        </span>
    </td>
    <td class="text-nowrap">
        <a href="{{ route('admin.catalog.categories.edit', $row) }}" class="btn btn-sm btn-outline-primary">Edit</a>
        <form method="POST" action="{{ route('admin.catalog.categories.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
    </td>
</tr>
