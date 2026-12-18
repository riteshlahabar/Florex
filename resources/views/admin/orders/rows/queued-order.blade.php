{{-- One order waiting for a decision (rule 5): paid online, or cash on delivery. --}}
@php($isPaid = $row->payment_status === \Florex\Orders\Enums\PaymentStatus::Paid)
<tr wire:key="queued-{{ $row->id }}">
    <td>
        <strong>{{ $row->order_number }}</strong><br>
        <small class="f-light">
            @foreach ($row->items as $item)
                {{ $item->quantity }} &times; {{ $item->product_name }}<br>
            @endforeach
        </small>
    </td>
    <td>{{ \App\Support\Dates::dateTime($row->placed_at) }}</td>
    <td>
        {{ \App\Support\Dates::date($row->delivery_date) }}<br>
        <small class="f-light">{{ $row->slot?->label }}</small>
    </td>
    <td>
        {{ $row->recipient_name }}<br>
        <small class="f-light">{{ $row->recipient_phone }}<br>{{ $row->pincode }}</small>
    </td>
    <td class="text-end">
        {{ $row->total_paise->format() }}<br>
        <small class="f-light">{{ $isPaid ? 'Paid online' : 'Cash on delivery' }}</small>
    </td>
    <td>
        {{-- Each opens a popup (admin.orders.modals.queue); only the popup's own button submits. --}}
        <div class="row-actions">
            <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#order-confirm-modal"
                    data-order-key="{{ $row->id }}" data-order-number="{{ $row->order_number }}">Confirm</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#order-reject-modal"
                    data-order-key="{{ $row->id }}" data-order-number="{{ $row->order_number }}"
                    data-submit-label="{{ $isPaid ? 'Reject and refund' : 'Reject order' }}">Reject</button>
        </div>
    </td>
</tr>
