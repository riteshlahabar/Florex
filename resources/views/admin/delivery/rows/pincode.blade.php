<tr>
    <td><strong>{{ $row->pincode }}</strong></td>
    <td>
        {{--
            Area and charge edited in place. The PIN is resent unchanged so an
            area edit cannot move it, and is_active is deliberately absent: the
            toggle owns that, and the Form Request only applies the flag when
            the field is present.
        --}}
        <form method="POST" action="{{ route('admin.delivery.pincodes.update', $row) }}" class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <input type="hidden" name="pincode" value="{{ $row->pincode }}">
            <div class="col-sm-5">
                <label class="form-label f-light small mb-1" for="area-{{ $row->id }}">Area</label>
                <input id="area-{{ $row->id }}" class="form-control form-control-sm" name="area_name" value="{{ $row->area_name }}" required>
            </div>
            <div class="col-sm-4">
                <label class="form-label f-light small mb-1" for="charge-{{ $row->id }}">Charge, in paise</label>
                <input id="charge-{{ $row->id }}" class="form-control form-control-sm" name="delivery_charge_paise"
                       value="{{ $row->delivery_charge_paise?->paise }}" inputmode="numeric"
                       placeholder="Default from settings">
            </div>
            <div class="col-sm-3">
                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
            </div>
        </form>
    </td>
    <td><span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Delivering' : 'Not delivering' }}</span></td>
    <td class="text-nowrap">
        <form method="POST" action="{{ route('admin.delivery.pincodes.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $row->is_active ? 'Stop delivering' : 'Start delivering' }}
            </button>
        </form>
    </td>
</tr>
