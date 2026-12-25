{{-- One payment. A test payment says so in its own badge, so it is never read as money. --}}
@php
    use App\Support\Dates;
    use Florex\Orders\Support\OrderStatusLabel;
    use Florex\Payments\Support\PaymentMethodLabel;
    $lastRefund = $row->refunds->sortBy('id')->last();
@endphp
<tr wire:key="payment-{{ $row->id }}">
    <td class="text-nowrap">{{ Dates::dateTime($row->created_at) }}</td>
    <td>
        @if ($row->order)
            @if (auth('admin')->user()?->can('orders.view'))
                <a href="{{ route('admin.orders.show', $row->order->order_number) }}"><strong>{{ $row->order->order_number }}</strong></a>
            @else
                <strong>{{ $row->order->order_number }}</strong>
            @endif
            <br><small class="f-light">{{ OrderStatusLabel::for($row->order->status) }}</small>
        @endif
    </td>
    <td>{{ $row->order?->user?->name }}<br><small class="f-light">{{ $row->order?->user?->phone }}</small></td>
    <td class="text-break">{{ $row->razorpay_payment_id ?? '—' }}</td>
    <td class="text-end">{{ $row->amount_paise->format() }}</td>
    <td>
        @if ($row->isTest())
            <span class="badge badge-light-warning">{{ PaymentMethodLabel::for($row->method) }}</span>
        @else
            {{ PaymentMethodLabel::for($row->method) }}
        @endif
    </td>
    <td>
        <span class="badge {{ $row->status->badge() }}">{{ $row->status->label() }}</span>
        @if ($lastRefund && $lastRefund->status !== \Florex\Payments\Enums\RefundStatus::Processed)
            <br><span class="badge {{ $lastRefund->status->badge() }}">{{ $lastRefund->status->label() }}</span>
        @endif
    </td>
    <td>
        <div class="row-actions">
            <a href="{{ route('admin.payments.show', $row) }}" class="row-icon" title="View" aria-label="View the payment for order {{ $row->order?->order_number }}">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
        </div>
    </td>
</tr>
