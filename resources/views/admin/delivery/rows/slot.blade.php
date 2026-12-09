<tr>
    <td><strong>{{ $row->label }}</strong></td>
    <td><span class="f-light">{{ \Illuminate\Support\Str::substr($row->start_time, 0, 5) }} &ndash; {{ \Illuminate\Support\Str::substr($row->end_time, 0, 5) }}</span></td>
    <td>
        <form method="POST" action="{{ route('admin.delivery.slots.update', $row) }}" class="d-flex align-items-center gap-2">
            @csrf
            @method('PATCH')
            {{-- The other fields are resent unchanged, so a capacity edit
                 cannot blank the label or the window. --}}
            <input type="hidden" name="label" value="{{ $row->label }}">
            <input type="hidden" name="start_time" value="{{ \Illuminate\Support\Str::substr($row->start_time, 0, 5) }}">
            <input type="hidden" name="end_time" value="{{ \Illuminate\Support\Str::substr($row->end_time, 0, 5) }}">
            <input type="hidden" name="sort_order" value="{{ $row->sort_order }}">
            <label class="form-label f-light small mb-0" for="capacity-{{ $row->id }}">Capacity</label>
            <input id="capacity-{{ $row->id }}" class="form-control form-control-sm w-auto" name="capacity" value="{{ $row->capacity }}" inputmode="numeric" size="5">
            <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
        </form>
    </td>
    <td class="text-end">{{ $row->sort_order }}</td>
    <td><span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Open' : 'Closed' }}</span></td>
    <td class="text-nowrap">
        <form method="POST" action="{{ route('admin.delivery.slots.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">{{ $row->is_active ? 'Close' : 'Reopen' }}</button>
        </form>
    </td>
</tr>
