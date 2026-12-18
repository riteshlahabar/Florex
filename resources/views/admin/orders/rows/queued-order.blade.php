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
    <td class="w-25 text-center">
        <form novalidate method="POST" action="{{ route('admin.orders.confirm', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-success">Confirm</button>
        </form>
        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="collapse"
                data-bs-target="#reject-{{ $row->id }}" aria-expanded="false"
                aria-controls="reject-{{ $row->id }}">Reject</button>

        {{--
            The reason is required and the customer is told it.
            "We could not accept your order" with no reason is
            worse than no message at all.
        --}}
        <div class="collapse" id="reject-{{ $row->id }}">
            <form novalidate method="POST" action="{{ route('admin.orders.reject', $row) }}" class="theme-form mt-2 text-start">
                @csrf
                <label class="form-label" for="reason-{{ $row->id }}">
                    Reason <span class="txt-danger">*</span>
                    <small class="f-light">(shown to the customer)</small>
                </label>
                <textarea id="reason-{{ $row->id }}" class="form-control" name="reason" rows="2" required
                          placeholder="e.g. Roses sold out at market this morning."></textarea>
                <button type="submit" class="btn btn-sm btn-danger mt-2">
                    {{ $isPaid ? 'Reject and refund' : 'Reject order' }}
                </button>
            </form>
        </div>
    </td>
</tr>
