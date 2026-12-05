<x-admin.layout title="Serviceable PIN codes">
    <h1>Serviceable PIN codes</h1>
    <p class="sub">
        Business rule 2: FLOREX delivers only to the PIN codes on this list. A customer
        whose PIN is not here, or is switched off, cannot check out at all &mdash; so this
        list is the delivery footprint.
    </p>

    <h2 style="font-size:16px">Add a PIN code</h2>
    <form method="POST" action="{{ route('admin.delivery.pincodes.store') }}" style="max-width:560px;margin-bottom:28px">
        @csrf
        <p>
            <label for="pincode">PIN code <span class="req">*</span></label>
            <input id="pincode" name="pincode" value="{{ old('pincode') }}" inputmode="numeric" required>
        </p>
        <p>
            <label for="area_name">Area name <span class="req">*</span></label>
            <input id="area_name" name="area_name" value="{{ old('area_name') }}" required>
        </p>
        <p>
            <label for="delivery_charge_paise">Delivery charge, in paise</label>
            <input id="delivery_charge_paise" name="delivery_charge_paise" value="{{ old('delivery_charge_paise') }}" inputmode="numeric">
            {{-- Null is meaningful here, so say so rather than defaulting to 0. --}}
            <span class="sub">Leave empty to use the default charge from settings. 0 means free delivery.</span>
        </p>
        <p>
            <label><input type="checkbox" name="is_active" value="1" checked style="width:auto"> Delivering now</label>
        </p>
        <button type="submit" class="go">Add PIN code</button>
    </form>

    <x-admin.import-form
        :action="route('admin.delivery.pincodes.import')"
        :headings="\Florex\Delivery\Http\Livewire\Admin\PincodesTable::HEADINGS"
        matched-on="PIN code"
    />

    <livewire:admin.delivery.pincodes-table />
</x-admin.layout>
