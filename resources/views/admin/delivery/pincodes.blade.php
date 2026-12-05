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

    <table>
        <thead>
            <tr>
                <th>PIN</th>
                <th>Area</th>
                <th>Delivery charge</th>
                <th>Status</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($pincodes as $pincode)
            <tr>
                <td><strong>{{ $pincode->pincode }}</strong></td>
                {{--
                    Editing the area and the charge in place. This form is the
                    whole reason admin.delivery.pincodes.update is reachable:
                    the route, its controller and its Form Request all existed
                    first, with a passing test posting to them directly, and no
                    way for an admin to get there.
                --}}
                <td colspan="2">
                    <form method="POST" action="{{ route('admin.delivery.pincodes.update', $pincode) }}">
                        @csrf
                        @method('PATCH')
                        {{-- Resent unchanged so an area edit cannot move the PIN. --}}
                        <input type="hidden" name="pincode" value="{{ $pincode->pincode }}">
                        <label class="sub" for="area-{{ $pincode->id }}">Area</label>
                        <input id="area-{{ $pincode->id }}" name="area_name"
                               value="{{ $pincode->area_name }}" required>
                        <label class="sub" for="charge-{{ $pincode->id }}">Charge, in paise</label>
                        <input id="charge-{{ $pincode->id }}" name="delivery_charge_paise"
                               value="{{ $pincode->delivery_charge_paise?->paise }}"
                               inputmode="numeric"
                               placeholder="Default from settings">
                        {{--
                            is_active is deliberately NOT in this form. The
                            toggle beside it owns that, and the Form Request
                            only applies the flag when the field is present -
                            so editing an area name cannot stop delivery to it.
                        --}}
                        <button type="submit" style="margin-top:6px">Save</button>
                    </form>
                </td>
                <td>{{ $pincode->is_active ? 'Delivering' : 'Not delivering' }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.delivery.pincodes.toggle', $pincode) }}" class="inline">
                        @csrf
                        <button type="submit" class="{{ $pincode->is_active ? 'no' : 'go' }}">
                            {{ $pincode->is_active ? 'Stop delivering' : 'Start delivering' }}
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5">
                    No PIN codes yet. <strong>Until one is added, nobody can check out.</strong>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>

    <div style="margin-top:16px">{{ $pincodes->links() }}</div>
</x-admin.layout>
