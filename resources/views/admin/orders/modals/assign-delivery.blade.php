{{--
    Give an order to a delivery person, or to another one: from the order menu and
    the order page. $deliveryStaff comes from OrdersServiceProvider's composer.
--}}
@php($assign = \App\Support\Admin\FormState::for('order-assign-modal'))

<x-admin.modal-form id="order-assign-modal" title="Delivery person" :state="$assign" submit="Assign" submit-class="btn-success"
                    :action-template="route('admin.orders.assign-delivery', '__ORDER__')">
    @if ($assign->hasError('rule'))
        <div class="alert alert-light-danger txt-danger" role="alert">{{ $assign->errors()->first('rule') }}</div>
    @endif
    <div class="row g-3">
        <x-admin.field name="delivery_staff_id" id="assign-staff" label="Delivery person" :required="true" col="col-12" :form="$assign"
                       help="Only active and available people are listed.">
            <select id="assign-staff" class="form-select" name="delivery_staff_id" required data-fill="staffId"
                    @if ($assign->hasError('delivery_staff_id')) aria-invalid="true" aria-describedby="assign-staff-error" @endif>
                @include('admin.delivery.partials.staff-options', ['selected' => (string) $assign->old('delivery_staff_id')])
            </select>
        </x-admin.field>
    </div>
</x-admin.modal-form>
