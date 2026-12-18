<tr>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td>{{ $row->type->label() }}</td>
    <td>
        <a class="f-w-500" href="{{ route('admin.content.home.edit', $row) }}">{{ $row->title ?? '(no title)' }}</a>
        @if ($row->subtitle)<br><small class="f-light">{{ $row->subtitle }}</small>@endif
    </td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Shown' : 'Hidden' }}</span>
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.content.home.edit', $row)" :name="($row->title ?: $row->type->label())" />
            <form method="POST" action="{{ route('admin.content.home.toggle', $row) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Hide' : 'Show' }}</button>
            </form>
        </div>
    </td>
</tr>
