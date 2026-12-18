{{--
    The popups behind the order actions menu (OrderAdminMenu), once per page.
    Every one posts to an existing route; the Form Request validates and the
    Action decides. Field names match those Form Requests.
--}}
@php
    use App\Support\Admin\FormState;
    $advance = FormState::for('order-advance-modal');
    $cancel = FormState::for('order-cancel-modal');
    $decline = FormState::for('order-decline-modal');
    $collected = FormState::for('order-cash-collected-modal');
    $refund = FormState::for('order-cash-refund-modal');
    $late = FormState::for('order-late-refund-modal');
    $today = now('Asia/Kolkata')->format('Y-m-d');
@endphp

<x-admin.modal-form id="order-advance-modal" title="Update order" :state="$advance" submit="Confirm" submit-class="btn-success"
                    :action-template="route('admin.orders.advance', '__ORDER__')">
    <input type="hidden" name="to" value="{{ $advance->old('to') }}" data-fill="to">
    @if ($advance->errors()->any())
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $advance->errors()->first() }}</div>
    @endif
    <p class="mb-0">Mark this order as <strong data-fill="statusLabel">the next step</strong>? The customer is told.</p>
</x-admin.modal-form>

<x-admin.modal-form id="order-cancel-modal" title="Cancel order" :state="$cancel" submit="Cancel order" submit-class="btn-danger" dismiss="Keep order"
                    :action-template="route('admin.orders.cancel', '__ORDER__')">
    <p>Stock and the delivery slot are released. A paid order is set to refund pending.</p>
    <div class="row g-3">
        <x-admin.field name="reason" id="cancel-reason" label="Reason (the customer sees it)" :required="true" col="col-12" :form="$cancel">
            <textarea id="cancel-reason" class="form-control" name="reason" rows="2" required data-fill="reason"
                      @if ($cancel->hasError('reason')) aria-invalid="true" aria-describedby="cancel-reason-error" @endif>{{ $cancel->old('reason') }}</textarea>
        </x-admin.field>
    </div>
</x-admin.modal-form>

<x-admin.modal-form id="order-decline-modal" title="Decline cancellation" :state="$decline" submit="Decline, keep the order"
                    :action-template="route('admin.orders.decline-cancellation', '__ORDER__')">
    <div class="row g-3">
        <x-admin.field name="decline_reason" id="decline-reason" label="Reason (the customer sees it)" :required="true" col="col-12" :form="$decline">
            <textarea id="decline-reason" class="form-control" name="decline_reason" rows="2" required
                      @if ($decline->hasError('decline_reason')) aria-invalid="true" aria-describedby="decline-reason-error" @endif>{{ $decline->old('decline_reason') }}</textarea>
        </x-admin.field>
    </div>
</x-admin.modal-form>

<x-admin.modal-form id="order-cash-collected-modal" title="Cash collected" :state="$collected" submit="Record cash collected" submit-class="btn-success"
                    :action-template="route('admin.orders.cash-collected', '__ORDER__')">
    @if ($collected->errors()->any())
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $collected->errors()->first() }}</div>
    @endif
    <p class="mb-0">Record <strong data-fill="amount">the order total</strong> as collected in cash? The payment becomes paid.</p>
</x-admin.modal-form>

<x-admin.modal-form id="order-cash-refund-modal" title="Record cash refund" :state="$refund" submit="Record refund" submit-class="btn-success"
                    :action-template="route('admin.orders.cash-refund', '__ORDER__')">
    <div class="row g-3">
        <x-admin.field name="refund_amount" id="refund-amount" label="Amount returned (₹)" :required="true" col="col-sm-6" :form="$refund">
            <input id="refund-amount" class="form-control" name="refund_amount" inputmode="decimal" required data-fill="amount"
                   value="{{ $refund->old('refund_amount') }}">
        </x-admin.field>
        <x-admin.field name="refunded_on" id="refunded-on" label="Returned on" :required="true" col="col-sm-6" :form="$refund">
            <input id="refunded-on" class="form-control" type="date" name="refunded_on" required max="{{ $today }}"
                   value="{{ $refund->old('refunded_on', $today) }}">
        </x-admin.field>
        <x-admin.field name="refund_note" id="refund-note" label="Note" col="col-12" :form="$refund">
            <input id="refund-note" class="form-control" name="refund_note" value="{{ $refund->old('refund_note') }}"
                   placeholder="e.g. handed to customer by delivery staff">
        </x-admin.field>
    </div>
</x-admin.modal-form>

<x-admin.modal-form id="order-late-refund-modal" title="Refund late payment" :state="$late" submit="Refund via Razorpay" submit-class="btn-danger"
                    :action-template="route('admin.orders.refund-late-payment', '__ORDER__')">
    @if ($late->hasError('late_payment'))
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $late->errors()->first('late_payment') }}</div>
    @endif
    <p>Refund <strong data-fill="amount">the payment</strong> received after this order expired?</p>
    <div class="row g-3">
        <x-admin.field name="late_reason" id="late-reason" label="Refund reason" :required="true" col="col-12" :form="$late">
            <input id="late-reason" class="form-control" name="late_reason" required
                   value="{{ $late->old('late_reason', 'Payment arrived after the order expired.') }}">
        </x-admin.field>
    </div>
</x-admin.modal-form>
