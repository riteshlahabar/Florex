{{--
    Cancel / cancellation request / COD cash, for one order. Each button only
    appears when its Action would accept it; the Actions check again anyway.
--}}
@php
    use Florex\Orders\Enums\OrderStatus;
    use Florex\Orders\Enums\PaymentMethod;
    use Florex\Orders\Enums\PaymentStatus;
    $canCancel = in_array($order->status, OrderStatus::adminCancellableStatuses(), true);
    $cashDue = $order->payment_method === PaymentMethod::Cod && $order->payment_status === PaymentStatus::Pending
        && in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Packed, OrderStatus::Dispatched, OrderStatus::Delivered], true);
@endphp

@if ($order->cancellation_requested_at)
    <x-admin.card title="Cancellation requested">
        <p class="mb-2">
            The customer asked to cancel on {{ \App\Support\Dates::dateTime($order->cancellation_requested_at) }}:
            <em>{{ $order->cancellation_request_reason }}</em>
        </p>
        <div class="row g-3">
            <form method="POST" action="{{ route('admin.orders.cancel', $order->order_number) }}" class="col-md-6">
                @csrf
                <x-admin.field name="reason" label="Approve - reason" :required="true" col="">
                    <input id="reason" class="form-control" name="reason" value="{{ old('reason', 'Cancelled at your request.') }}" required>
                </x-admin.field>
                <button type="submit" class="btn btn-danger mt-2">Approve and cancel</button>
            </form>
            <form method="POST" action="{{ route('admin.orders.decline-cancellation', $order->order_number) }}" class="col-md-6">
                @csrf
                <x-admin.field name="decline_reason" label="Decline - reason" :required="true" col="">
                    <input id="decline_reason" class="form-control" name="decline_reason" value="{{ old('decline_reason') }}" required>
                </x-admin.field>
                <button type="submit" class="btn btn-outline-primary mt-2">Decline, keep the order</button>
            </form>
        </div>
    </x-admin.card>
@elseif ($canCancel)
    <x-admin.card title="Cancel this order">
        <p class="f-light">Releases the delivery slot and coupon, gives back stock that was not yet used, and asks Razorpay for a refund if the order was paid online.</p>
        <form method="POST" action="{{ route('admin.orders.cancel', $order->order_number) }}" class="row g-2 align-items-end"
              onsubmit="return confirm('Cancel order {{ $order->order_number }}?');">
            @csrf
            <x-admin.field name="reason" label="Reason (the customer sees it)" :required="true" col="col-md-9">
                <input id="reason" class="form-control" name="reason" value="{{ old('reason') }}" required>
            </x-admin.field>
            <div class="col-md-3"><button type="submit" class="btn btn-outline-danger w-100">Cancel order</button></div>
        </form>
    </x-admin.card>
@endif

@if ($cashDue)
    <x-admin.card title="Cash on delivery">
        @error('payment')<div class="alert alert-light-danger" role="alert">{{ $message }}</div>@enderror
        <p class="f-light">Payment stays pending until the cash is in hand.</p>
        <form method="POST" action="{{ route('admin.orders.cash-collected', $order->order_number) }}">
            @csrf
            <button type="submit" class="btn btn-success">Cash collected ({{ $order->total_paise->format() }})</button>
        </form>
    </x-admin.card>
@endif

@if ($order->status === OrderStatus::Expired && $order->payment_status === PaymentStatus::Paid)
    <x-admin.card title="Late payment - needs review">
        @error('late_payment')<div class="alert alert-light-danger" role="alert">{{ $message }}</div>@enderror
        <p>Razorpay received {{ $order->total_paise->format() }} after this order expired. The order was not confirmed and nothing was refunded automatically. Check the payment in Razorpay, then decide.</p>
        <form method="POST" action="{{ route('admin.orders.refund-late-payment', $order->order_number) }}" class="row g-2 align-items-end">
            @csrf
            <x-admin.field name="late_reason" label="Refund reason" :required="true" col="col-md-9">
                <input id="late_reason" class="form-control" name="late_reason" value="{{ old('late_reason', 'Payment arrived after the order expired.') }}" required>
            </x-admin.field>
            <div class="col-md-3"><button type="submit" class="btn btn-outline-danger w-100">Refund via Razorpay</button></div>
        </form>
    </x-admin.card>
@endif

@if ($order->payment_method === PaymentMethod::Cod && $order->payment_status === PaymentStatus::RefundPending)
    <x-admin.card title="Cash refund pending">
        <p class="f-light">The cash collected for this order must be handed back. Record it here once it is done - the payment stays "Refund pending" until then.</p>
        <form method="POST" action="{{ route('admin.orders.cash-refund', $order->order_number) }}" class="row g-2 align-items-end">
            @csrf
            <x-admin.field name="refund_amount" label="Amount returned (₹)" :required="true" col="col-md-3">
                <input id="refund_amount" class="form-control" name="refund_amount" inputmode="decimal" required
                       value="{{ old('refund_amount', $order->total_paise->rupees()) }}">
            </x-admin.field>
            <x-admin.field name="refunded_on" label="Returned on" :required="true" col="col-md-3">
                <input id="refunded_on" class="form-control" type="date" name="refunded_on" required
                       value="{{ old('refunded_on', now('Asia/Kolkata')->format('Y-m-d')) }}" max="{{ now('Asia/Kolkata')->format('Y-m-d') }}">
            </x-admin.field>
            <x-admin.field name="refund_note" label="Note" col="col-md-4">
                <input id="refund_note" class="form-control" name="refund_note" value="{{ old('refund_note') }}" placeholder="e.g. handed to customer by delivery staff">
            </x-admin.field>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Record refund</button></div>
        </form>
    </x-admin.card>
@endif
