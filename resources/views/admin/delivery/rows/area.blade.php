<tr>
    <td><span class="badge badge-light-primary">{{ $row->type->label() }}</span></td>
    <td>
        {{-- Only the charge is edited in place; a different place is a new area. --}}
        <form method="POST" action="{{ route('admin.delivery.areas.update', $row) }}" class="row g-2 align-items-end">
            @csrf
            @method('PATCH')
            <div class="col-sm-5">
                <span class="f-light small d-block mb-1">Area</span>
                <strong>{{ $row->displayName() }}</strong>
            </div>
            <div class="col-sm-4">
                <label class="form-label f-light small mb-1" for="area-charge-{{ $row->id }}">Charge, in paise</label>
                <input id="area-charge-{{ $row->id }}" class="form-control form-control-sm" name="delivery_charge_paise"
                       value="{{ $row->delivery_charge_paise?->paise }}" inputmode="numeric" placeholder="Default from settings">
            </div>
            <div class="col-sm-3">
                <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
            </div>
        </form>
    </td>
    <td><span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">{{ $row->is_active ? 'Delivering' : 'Not delivering' }}</span></td>
    <td class="text-nowrap">
        <form method="POST" action="{{ route('admin.delivery.areas.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $row->is_active ? 'Stop delivering' : 'Start delivering' }}
            </button>
        </form>
    </td>
</tr>
