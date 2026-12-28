{{-- How the order is paid, and every payment and refund recorded against it. --}}
@php
    use App\Support\Dates;
    use Florex\Orders\Support\OrderBadge;
@endphp

<x-admin.card title="Payment">
    <dl class="row mb-0">
        <dt class="col-5 f-light fw-normal">Method</dt>
        <dd class="col-7 text-end">{{ $order->payment_method->label() }}</dd>
        <dt class="col-5 f-light fw-normal">Status</dt>
        <dd class="col-7 text-end"><span class="badge {{ OrderBadge::payment($order->payment_status) }}">{{ $order->payment_status->label() }}</span></dd>
        <dt class="col-5 f-light fw-normal">Total</dt>
        <dd class="col-7 text-end mb-0">{{ $order->total_paise->format() }}</dd>
    </dl>

    @foreach ($order->payments as $payment)
        <div class="border-top pt-2 mt-3">
            <p class="mb-1">
                <strong>{{ match ($payment->method) {
                    \Florex\Payments\Models\Payment::METHOD_CASH => 'Cash collected',
                    \Florex\Payments\Models\Payment::METHOD_TEST => 'Test payment - no money taken',
                    default => 'Online payment',
                } }}</strong>
                &middot; {{ $payment->amount_paise->format() }}
            </p>
            <p class="f-light small mb-0">
                {{ Dates::dateTime($payment->verified_at ?? $payment->created_at) }}
                @if ($payment->razorpay_payment_id) &middot; {{ $payment->razorpay_payment_id }} @endif
            </p>
            @foreach ($payment->refunds as $refund)
                <p class="f-light small mb-0">
                    {{ $refund->status->label() }} {{ $refund->amount_paise->format() }}
                    @if ($refund->processed_at) &middot; {{ Dates::dateTime($refund->processed_at) }} @endif
                </p>
            @endforeach
            @if (auth('admin')->user()?->can('payments.view'))
                <a class="small" href="{{ route('admin.payments.show', $payment) }}">Open payment</a>
            @endif
        </div>
    @endforeach
</x-admin.card>
