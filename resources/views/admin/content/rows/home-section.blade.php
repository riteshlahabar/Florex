@php($name = $row->title ?: $row->type->label())
<tr wire:key="home-section-{{ $row->id }}">
    <td class="text-end text-nowrap">
        {{ $row->sort_order }}
        <form novalidate method="POST" action="{{ route('admin.content.home.move', [$row, 'up']) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-light px-2 py-0" title="Move up" aria-label="Move {{ $name }} up">&uarr;</button>
        </form>
        <form novalidate method="POST" action="{{ route('admin.content.home.move', [$row, 'down']) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-light px-2 py-0" title="Move down" aria-label="Move {{ $name }} down">&darr;</button>
        </form>
    </td>
    <td>{{ $row->type->label() }}</td>
    <td>
        <a class="f-w-500" href="{{ route('admin.content.home.edit', $row) }}">{{ $row->title ?? '(no title)' }}</a>
        @if ($row->subtitle)<br><small class="f-light">{{ $row->subtitle }}</small>@endif
    </td>
    <td>
        <x-admin.row-toggle :action="route('admin.content.home.toggle', $row)" id="home-section-active-{{ $row->id }}" :active="$row->is_active" :name="$name" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.home.edit', $row)" :name="$name" />
            <x-admin.row-delete :action="route('admin.content.home.destroy', $row)" :name="$name" />
        </div>
    </td>
</tr>
