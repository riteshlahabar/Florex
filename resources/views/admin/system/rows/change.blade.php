{{-- One changed field. A long value is cut here and whole in the export and on hover. --}}
@php
    use Florex\Admin\Enums\AuditType;
    use Illuminate\Support\Str;
@endphp
<tr wire:key="change-{{ $row->id }}">
    <td class="text-nowrap">{{ \App\Support\Dates::dateTime($row->created_at) }}</td>
    <td>{{ $row->admin_name ?? \Florex\Admin\Repositories\AuditLogRepository::SERVER_LABEL }}</td>
    <td><span class="badge badge-light-primary">{{ $row->type->label() }}</span></td>
    <td class="text-break">
        @if ($row->type === AuditType::Customer)
            {{-- Named by number only; the name is on their page. --}}
            <a href="{{ route('admin.customers.show', $row->record_id) }}">{{ $row->record }}</a>
        @else
            {{ $row->record }}
        @endif
    </td>
    <td>{{ $row->field }}</td>
    <td class="text-break" title="{{ $row->old_value }}">{{ Str::limit((string) $row->old_value, 120) }}</td>
    <td class="text-break" title="{{ $row->new_value }}">{{ Str::limit((string) $row->new_value, 120) }}</td>
</tr>
