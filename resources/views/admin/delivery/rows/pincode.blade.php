<tr>
    <td><strong>{{ $row->pincode }}</strong></td>
    <td>
        {{--
            Area and charge edited in place. The PIN is resent unchanged so an
            area edit cannot move it, and is_active is deliberately absent: the
            toggle owns that, and the Form Request only applies the flag when
            the field is present.
        --}}
        <form method="POST" action="{{ route('admin.delivery.pincodes.update', $row) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="pincode" value="{{ $row->pincode }}">
            <label class="sub" for="area-{{ $row->id }}">Area</label>
            <input id="area-{{ $row->id }}" name="area_name" value="{{ $row->area_name }}" required>
            <label class="sub" for="charge-{{ $row->id }}">Charge, in paise</label>
            <input id="charge-{{ $row->id }}" name="delivery_charge_paise"
                   value="{{ $row->delivery_charge_paise?->paise }}" inputmode="numeric"
                   placeholder="Default from settings">
            <button type="submit" style="margin-top:6px">Save</button>
        </form>
    </td>
    <td><span class="pill {{ $row->is_active ? 'on' : 'off' }}">{{ $row->is_active ? 'Delivering' : 'Not delivering' }}</span></td>
    <td>
        <form method="POST" action="{{ route('admin.delivery.pincodes.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">
                {{ $row->is_active ? 'Stop delivering' : 'Start delivering' }}
            </button>
        </form>
    </td>
</tr>
