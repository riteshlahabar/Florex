@php($heading = 'Edit PIN code '.$pincode->pincode)
<x-admin.layout :title="$heading" :breadcrumbs="['Delivery' => null, 'PIN codes' => route('admin.delivery.pincodes'), $heading => null]">
    <form method="POST" action="{{ route('admin.delivery.pincodes.update', $pincode) }}" class="theme-form">
        @csrf
        @method('PATCH')

        <x-admin.card :title="$heading" sub="The PIN code can be changed only while no order or saved address uses it.">
            <div class="row g-3">
                <x-admin.field name="pincode" label="PIN code" :required="true">
                    <input id="pincode" class="form-control" name="pincode" value="{{ old('pincode', $pincode->pincode) }}" inputmode="numeric" required maxlength="6"
                           aria-invalid="{{ $errors->has('pincode') ? 'true' : 'false' }}" aria-describedby="pincode-error">
                </x-admin.field>
                <x-admin.field name="area_name" label="Area name" :required="true">
                    <input id="area_name" class="form-control" name="area_name" value="{{ old('area_name', $pincode->area_name) }}" required maxlength="120"
                           aria-invalid="{{ $errors->has('area_name') ? 'true' : 'false' }}" aria-describedby="area_name-error">
                </x-admin.field>
                {{-- Null is meaningful here, so say so rather than defaulting to 0. --}}
                <x-admin.field name="delivery_charge" label="Delivery charge (₹)"
                               help="Leave empty to use the default charge from settings. 0 means free delivery.">
                    <input id="delivery_charge" class="form-control" name="delivery_charge" inputmode="decimal" placeholder="Default from settings"
                           value="{{ old('delivery_charge', $pincode->delivery_charge_paise?->rupees()) }}"
                           aria-invalid="{{ $errors->has('delivery_charge') ? 'true' : 'false' }}" aria-describedby="delivery_charge-error">
                </x-admin.field>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Save PIN code</button>
                <a href="{{ route('admin.delivery.pincodes') }}" class="btn btn-light">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-admin.layout>
