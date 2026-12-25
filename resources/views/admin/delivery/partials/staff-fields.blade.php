{{--
    The fields of a delivery person, for the add form and the edit page.

    $form    this form's FormState
    $person  the DeliveryStaff being edited, or null when adding
--}}
<div class="row g-3">
    <x-admin.field :form="$form" name="name" label="Name" :required="true">
        <input id="name" class="form-control" name="name" value="{{ $form->old('name', $person?->name) }}" required maxlength="120"
               aria-invalid="{{ $form->hasError('name') ? 'true' : 'false' }}" aria-describedby="name-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="employee_code" label="Employee ID" :required="true">
        <input id="employee_code" class="form-control" name="employee_code" value="{{ $form->old('employee_code', $person?->employee_code) }}" required maxlength="30"
               aria-invalid="{{ $form->hasError('employee_code') ? 'true' : 'false' }}" aria-describedby="employee_code-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="phone" label="Mobile" :required="true">
        <input id="phone" class="form-control" name="phone" value="{{ $form->old('phone', $person?->phone) }}" inputmode="numeric" required maxlength="15"
               aria-invalid="{{ $form->hasError('phone') ? 'true' : 'false' }}" aria-describedby="phone-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="vehicle_details" label="Vehicle details">
        <input id="vehicle_details" class="form-control" name="vehicle_details" value="{{ $form->old('vehicle_details', $person?->vehicle_details) }}" maxlength="120"
               aria-invalid="{{ $form->hasError('vehicle_details') ? 'true' : 'false' }}" aria-describedby="vehicle_details-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="assigned_area" label="Assigned area">
        <input id="assigned_area" class="form-control" name="assigned_area" value="{{ $form->old('assigned_area', $person?->assigned_area) }}" maxlength="120"
               aria-invalid="{{ $form->hasError('assigned_area') ? 'true' : 'false' }}" aria-describedby="assigned_area-error">
    </x-admin.field>
    <x-admin.field :form="$form" name="is_available" label="Available" :required="true" help="Only available people can be given orders.">
        @php($available = (string) $form->old('is_available', ($person?->is_available ?? true) ? '1' : '0'))
        <select id="is_available" class="form-select" name="is_available" required
                aria-invalid="{{ $form->hasError('is_available') ? 'true' : 'false' }}" aria-describedby="is_available-error">
            <option value="1" @selected($available === '1')>Yes</option>
            <option value="0" @selected($available === '0')>No</option>
        </select>
    </x-admin.field>
</div>
