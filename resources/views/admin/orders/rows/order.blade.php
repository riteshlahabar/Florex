@php
    use Florex\Orders\Enums\OrderStatus;
    use Florex\Orders\Enums\PaymentStatus;
    use Florex\Orders\Support\OrderBadge;
@endphp
<tr wire:key="order-{{ $row->id }}">
    <td><a href="{{ route('admin.orders.show', $row->order_number) }}"><strong>{{ $row->order_number }}</strong></a></td>
    <td>{{ \App\Support\Dates::dateTime($row->placed_at) }}</td>
    <td>
        {{ \App\Support\Dates::date($row->delivery_date) }}<br>
        <small class="f-light">{{ $row->slot?->label }}</small>
    </td>
    <td>
        {{ $row->recipient_name }}<br>
        <small class="f-light">{{ $row->recipient_phone }}</small>
    </td>
    <td class="text-end">{{ $row->total_paise->format() }}</td>
    <td>
        <span class="badge {{ OrderBadge::status($row->status) }}">{{ \Florex\Orders\Http\Livewire\Admin\OrdersTable::label($row->status) }}</span>
        @if ($row->status === OrderStatus::Expired && $row->payment_status === PaymentStatus::Paid)
            <br><span class="badge badge-light-danger">Late payment - review</span>
        @endif
    </td>
    <td>
        <span class="badge {{ OrderBadge::payment($row->payment_status) }}">{{ $row->payment_status->label() }}</span><br>
        <small class="f-light">{{ $row->payment_method->label() }}</small>
    </td>
    <td>
        <div class="row-actions">
            <a href="{{ route('admin.orders.show', $row->order_number) }}" class="row-icon" title="View" aria-label="View order {{ $row->order_number }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
            @include('admin.orders.partials.action-menu', ['order' => $row])
        </div>
    </td>
</tr>
