{{--
    Gives the orders ticked in the list below to one person. The tick boxes name
    this form, so it can sit outside the Livewire table. $deliveryStaff comes from
    OrdersServiceProvider's composer.
--}}
@php($many = \App\Support\Admin\FormState::main('assign-many'))
<form novalidate method="POST" action="{{ route('admin.delivery.deliveries.assign') }}" class="theme-form" id="assign-many-form">
    @csrf
    {{ $many->marker() }}
    <x-admin.card title="Assign ticked orders">
        <div class="row g-3">
            <x-admin.field :form="$many" name="delivery_staff_id" id="assign-many-staff" label="Delivery person" :required="true"
                           help="Tick orders in the list below. Only packed orders that are not delivered yet can be ticked.">
                <select id="assign-many-staff" class="form-select" name="delivery_staff_id" required
                        aria-invalid="{{ $many->hasError('delivery_staff_id') ? 'true' : 'false' }}" aria-describedby="assign-many-staff-error">
                    @include('admin.delivery.partials.staff-options', ['selected' => (string) $many->old('delivery_staff_id')])
                </select>
            </x-admin.field>
        </div>
        @if ($many->hasError('orders'))
            <div class="invalid-feedback d-block" role="alert">{{ $many->errors()->first('orders') }}</div>
        @endif

        <div class="mt-4">
            <button type="submit" class="btn btn-success">Assign</button>
        </div>
    </x-admin.card>
</form>
