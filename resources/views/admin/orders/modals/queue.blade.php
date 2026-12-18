{{--
    The confirmation queue's two decisions (rule 5), once per page. The row's
    Confirm / Reject buttons open these; only the popup's own button submits.
--}}
@php
    use App\Support\Admin\FormState;
    $confirm = FormState::for('order-confirm-modal');
    $reject = FormState::for('order-reject-modal');
@endphp

<x-admin.modal-form id="order-confirm-modal" title="Confirm order" :state="$confirm" submit="Confirm" submit-class="btn-success"
                    :action-template="route('admin.orders.confirm', '__ORDER__')">
    @if ($confirm->errors()->any())
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $confirm->errors()->first() }}</div>
    @endif
    <p class="mb-0">Confirm order <strong data-fill="orderNumber"></strong>? Stock will be deducted and the customer is told the order is accepted.</p>
</x-admin.modal-form>

<x-admin.modal-form id="order-reject-modal" title="Reject order" :state="$reject" submit="Reject order" submit-class="btn-danger"
                    :action-template="route('admin.orders.reject', '__ORDER__')">
    <p>Stock and the delivery slot are released. A paid order is set to refund pending.</p>
    <div class="row g-3">
        <x-admin.field name="reason" id="reject-reason" label="Reason (shown to the customer)" :required="true" col="col-12" :form="$reject">
            <textarea id="reject-reason" class="form-control" name="reason" rows="2" required
                      placeholder="e.g. Roses sold out at market this morning."
                      @if ($reject->hasError('reason')) aria-invalid="true" aria-describedby="reject-reason-error" @endif>{{ $reject->old('reason') }}</textarea>
        </x-admin.field>
    </div>
</x-admin.modal-form>
