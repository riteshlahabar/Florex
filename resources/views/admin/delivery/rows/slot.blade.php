<tr>
    <td><strong>{{ $row->label }}</strong></td>
    <td><span class="sub">{{ \Illuminate\Support\Str::substr($row->start_time, 0, 5) }} &ndash; {{ \Illuminate\Support\Str::substr($row->end_time, 0, 5) }}</span></td>
    <td>
        <form method="POST" action="{{ route('admin.delivery.slots.update', $row) }}" class="inline">
            @csrf
            @method('PATCH')
            {{-- The other fields are resent unchanged, so a capacity edit
                 cannot blank the label or the window. --}}
            <input type="hidden" name="label" value="{{ $row->label }}">
            <input type="hidden" name="start_time" value="{{ \Illuminate\Support\Str::substr($row->start_time, 0, 5) }}">
            <input type="hidden" name="end_time" value="{{ \Illuminate\Support\Str::substr($row->end_time, 0, 5) }}">
            <input type="hidden" name="sort_order" value="{{ $row->sort_order }}">
            <label class="sub" for="capacity-{{ $row->id }}">Capacity</label>
            <input id="capacity-{{ $row->id }}" name="capacity" value="{{ $row->capacity }}" inputmode="numeric" style="width:80px">
            <button type="submit">Save</button>
        </form>
    </td>
    <td style="text-align:right">{{ $row->sort_order }}</td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Open' : 'Closed' }}</span></td>
    <td>
        <form method="POST" action="{{ route('admin.delivery.slots.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">{{ $row->is_active ? 'Close' : 'Reopen' }}</button>
        </form>
    </td>
</tr>
