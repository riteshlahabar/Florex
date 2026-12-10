<x-admin.layout title="Serviceable PIN codes" :breadcrumbs="['Delivery' => null, 'PIN codes' => null]">
    <x-admin.card title="Serviceable PIN codes">
        <x-slot:sub>
            Business rule 2: FLOREX delivers to the PIN codes on this list, plus any city, state or
            all-India area on the <a href="{{ route('admin.delivery.areas') }}">Service areas</a> screen.
            A PIN listed here always uses its own area name and charge, even inside a wider area.
            A customer covered by neither cannot check out.
        </x-slot:sub>
    </x-admin.card>

    <form method="POST" action="{{ route('admin.delivery.pincodes.store') }}" class="theme-form">
        @csrf
        <x-admin.card title="Add a PIN code">
            <div class="row g-3">
                <x-admin.field name="pincode" label="PIN code" :required="true" col="col-md-3">
                    <input id="pincode" class="form-control" name="pincode" value="{{ old('pincode') }}" inputmode="numeric" required>
                </x-admin.field>
                <x-admin.field name="area_name" label="Area name" :required="true" col="col-md-5">
                    <input id="area_name" class="form-control" name="area_name" value="{{ old('area_name') }}" required>
                </x-admin.field>
                {{-- Null is meaningful here, so say so rather than defaulting to 0. --}}
                <x-admin.field name="delivery_charge_paise" label="Delivery charge, in paise" col="col-md-4"
                               help="Leave empty to use the default charge from settings. 0 means free delivery.">
                    <input id="delivery_charge_paise" class="form-control" name="delivery_charge_paise" value="{{ old('delivery_charge_paise') }}" inputmode="numeric">
                </x-admin.field>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1" checked>
                        <label class="form-check-label" for="is_active">Delivering now</label>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-success">Add PIN code</button>
            </div>
        </x-admin.card>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.pincodes.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\PincodesTable::HEADINGS"
        matched-on="PIN code"
    />

    <livewire:admin.delivery.pincodes-table />
</x-admin.layout>
