<tr wire:key="slot-{{ $row->id }}">
    <td><a href="{{ route('admin.delivery.slots.edit', $row) }}" class="f-w-500">{{ $row->label }}</a></td>
    <td>
        @if ($row->available_from === null && $row->available_until === null)
            <span class="f-light">Every day</span>
        @else
            {{ \App\Support\Dates::date($row->available_from) ?? 'Any date' }} &ndash; {{ \App\Support\Dates::date($row->available_until) ?? 'no end' }}
        @endif
    </td>
    <td>{{ \Illuminate\Support\Str::substr($row->start_time, 0, 5) }} &ndash; {{ \Illuminate\Support\Str::substr($row->end_time, 0, 5) }}</td>
    <td class="text-end">{{ $row->capacity }}</td>
    <td>
        <x-admin.row-toggle :action="route('admin.delivery.slots.toggle', $row)" id="slot-active-{{ $row->id }}" :active="$row->is_active" :name="$row->label" />
    </td>
    <td>
        <div class="row-actions">
            <x-admin.row-edit :href="route('admin.delivery.slots.edit', $row)" :name="$row->label" />
            <x-admin.row-delete :action="route('admin.delivery.slots.destroy', $row)" :name="$row->label" />
        </div>
    </td>
</tr>
