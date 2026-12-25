{{--
    What became of a delivery: delivered with proof, failed, tried again or
    rescheduled. On every page with the order menu, so Delivered always asks for
    its proof. $deliverySlots comes from OrdersServiceProvider's composer.
--}}
@php
    use App\Support\Admin\FormState;
    use Florex\Orders\Enums\DeliveryFailureReason;
    $delivered = FormState::for('order-delivered-modal');
    $failed = FormState::for('order-failed-modal');
    $retry = FormState::for('order-retry-modal');
    $reschedule = FormState::for('order-reschedule-modal');
@endphp

<x-admin.modal-form id="order-delivered-modal" title="Mark delivered" :state="$delivered" submit="Mark delivered" submit-class="btn-success"
                    :action-template="route('admin.orders.delivered', '__ORDER__')">
    @if ($delivered->hasError('rule'))
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $delivered->errors()->first('rule') }}</div>
    @endif
    <div class="row g-3">
        <x-admin.field name="received_by" id="delivered-received-by" label="Received by" :required="true" col="col-12" :form="$delivered">
            <input id="delivered-received-by" class="form-control" name="received_by" value="{{ $delivered->old('received_by') }}" required maxlength="120" data-fill="receivedBy"
                   @if ($delivered->hasError('received_by')) aria-invalid="true" aria-describedby="delivered-received-by-error" @endif>
        </x-admin.field>
        <x-admin.field name="delivered_at" id="delivered-at" label="Delivered at (dd-mm-yyyy HH:mm)" :required="true" col="col-12" :form="$delivered">
            <input id="delivered-at" class="form-control" name="delivered_at" value="{{ $delivered->old('delivered_at', \App\Support\Dates::dateTime(now())) }}" required maxlength="16" autocomplete="off" data-fill-now
                   @if ($delivered->hasError('delivered_at')) aria-invalid="true" aria-describedby="delivered-at-error" @endif>
        </x-admin.field>
        <x-admin.field name="remarks" id="delivered-remarks" label="Remarks (staff only)" col="col-12" :form="$delivered">
            <textarea id="delivered-remarks" class="form-control" name="remarks" rows="2" maxlength="500" data-fill="remarks"
                      @if ($delivered->hasError('remarks')) aria-invalid="true" aria-describedby="delivered-remarks-error" @endif>{{ $delivered->old('remarks') }}</textarea>
        </x-admin.field>
    </div>
</x-admin.modal-form>

<x-admin.modal-form id="order-failed-modal" title="Delivery failed" :state="$failed" submit="Mark as failed" submit-class="btn-danger"
                    :action-template="route('admin.orders.delivery-failed', '__ORDER__')">
    @if ($failed->hasError('rule'))
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $failed->errors()->first('rule') }}</div>
    @endif
    <div class="row g-3">
        <x-admin.field name="failure_reason" id="failed-reason" label="Reason (staff only)" :required="true" col="col-12" :form="$failed">
            <select id="failed-reason" class="form-select" name="failure_reason" required data-fill="failureReason"
                    @if ($failed->hasError('failure_reason')) aria-invalid="true" aria-describedby="failed-reason-error" @endif>
                <option value="">Choose a reason</option>
                @foreach (DeliveryFailureReason::cases() as $reason)
                    <option value="{{ $reason->value }}" @selected($failed->old('failure_reason') === $reason->value)>{{ $reason->label() }}</option>
                @endforeach
            </select>
        </x-admin.field>
        <x-admin.field name="remarks" id="failed-remarks" label="Remarks (staff only)" col="col-12" :form="$failed">
            <textarea id="failed-remarks" class="form-control" name="remarks" rows="2" maxlength="500" data-fill="remarks"
                      @if ($failed->hasError('remarks')) aria-invalid="true" aria-describedby="failed-remarks-error" @endif>{{ $failed->old('remarks') }}</textarea>
        </x-admin.field>
    </div>
</x-admin.modal-form>

<x-admin.modal-form id="order-retry-modal" title="Try delivery again" :state="$retry" submit="Try again" submit-class="btn-success"
                    :action-template="route('admin.orders.retry-delivery', '__ORDER__')">
    @if ($retry->hasError('rule'))
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $retry->errors()->first('rule') }}</div>
    @endif
    <p class="mb-0">Try this order again on <strong data-fill="deliveryDay">the same day</strong>, in the same slot? For another day, use Reschedule delivery.</p>
</x-admin.modal-form>

<x-admin.modal-form id="order-reschedule-modal" title="Reschedule delivery" :state="$reschedule" submit="Reschedule" submit-class="btn-success"
                    :action-template="route('admin.orders.reschedule-delivery', '__ORDER__')">
    @foreach (['rule', 'pincode'] as $refusal)
        @if ($reschedule->hasError($refusal))
            <div class="alert alert-light-danger txt-danger" role="alert">{{ $reschedule->errors()->first($refusal) }}</div>
        @endif
    @endforeach
    <p>The customer sees the new date and slot on their order.</p>
    <div class="row g-3">
        <x-admin.field name="delivery_date" label="New delivery date" :required="true" col="col-12" :form="$reschedule">
            <x-admin.date-input name="delivery_date" :value="$reschedule->old('delivery_date')" :min="\App\Support\Dates::today()->format('Y-m-d')"
                                :invalid="$reschedule->hasError('delivery_date')" label="the new delivery date" data-fill="deliveryDate" required />
        </x-admin.field>
        <x-admin.field name="delivery_slot_id" id="reschedule-slot" label="Delivery slot" :required="true" col="col-12" :form="$reschedule">
            <select id="reschedule-slot" class="form-select" name="delivery_slot_id" required data-fill="slotId"
                    @if ($reschedule->hasError('delivery_slot_id')) aria-invalid="true" aria-describedby="reschedule-slot-error" @endif>
                <option value="">Choose a slot</option>
                @foreach ($deliverySlots as $slot)
                    <option value="{{ $slot->id }}" @selected((string) $reschedule->old('delivery_slot_id') === (string) $slot->id)>{{ $slot->label }}</option>
                @endforeach
            </select>
        </x-admin.field>
    </div>
</x-admin.modal-form>
