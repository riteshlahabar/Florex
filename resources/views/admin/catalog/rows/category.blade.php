{{--
    One category.

    The indent is the tree: the repository's default order puts a parent
    immediately before its own children, so one level of padding reads as the
    hierarchy without a nested table. Sorting by a column flattens the order on
    purpose, and the indent then just marks which rows are children.
--}}
<tr>
    <td @if($row->parent_id !== null) style="padding-left:34px" @endif>
        @if ($row->parent_id !== null)
            <span class="muted">&#8627;</span>
        @endif
        <a href="{{ route('admin.catalog.categories.edit', $row) }}">{{ $row->name }}</a>
        @if ($row->parent !== null)
            <br><span class="sub">under {{ $row->parent->name }}</span>
        @endif
    </td>
    <td class="mono">{{ $row->slug }}</td>
    <td style="text-align:right">{{ $row->products_count }}</td>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td>
        <span class="pill {{ $row->show_in_menu ? 'on' : 'off' }}">
            {{ $row->show_in_menu ? 'Shown' : 'Hidden' }}
        </span>
    </td>
    <td>
        <span class="pill {{ $row->is_active ? 'on' : 'off' }}">
            {{ $row->is_active ? 'Live' : 'Switched off' }}
        </span>
    </td>
    <td>
        <a href="{{ route('admin.catalog.categories.edit', $row) }}" class="btn">Edit</a>
        <form method="POST" action="{{ route('admin.catalog.categories.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
    </td>
</tr>
