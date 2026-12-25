{{-- One line of the stock history. --}}
@php
    $signed = fn (int $change): string => $change === 0 ? '—' : ($change > 0 ? '+' : '').$change;
@endphp
<tr wire:key="movement-{{ $row->id }}">
    <td class="text-nowrap">{{ \App\Support\Dates::dateTime($row->created_at) }}</td>
    <td><span class="badge badge-light-primary">{{ $row->type->label() }}</span></td>
    <td class="text-end">{{ $signed($row->stock_change) }}</td>
    <td class="text-end">{{ $row->stock_after }}</td>
    <td class="text-end">{{ $signed($row->reserved_change) }}</td>
    <td class="text-end">{{ $row->reserved_after }}</td>
    <td>
        @if ($row->order_number && auth('admin')->user()?->can('orders.view'))
            <a href="{{ route('admin.orders.show', $row->order_number) }}">{{ $row->order_number }}</a>
        @else
            {{ $row->order_number }}
        @endif
    </td>
    <td class="text-break">{{ $row->reason }}@if ($row->remarks)<br><small class="f-light">{{ $row->remarks }}</small>@endif</td>
    <td>{{ $row->admin_name ?? 'System' }}</td>
</tr>
