{{--
    One colour.

    The edit form is inline because a colour is four fields - a separate page
    for it would be three clicks to change a hex code. `is_active` is
    deliberately NOT in this form: the toggle beside it owns that, and
    ColourRequest only applies the flag when the field is present, so renaming
    a colour cannot pull it out of the shop filter.
--}}
<tr>
    <td colspan="4">
        <form method="POST" action="{{ route('admin.catalog.colours.update', $row) }}">
            @csrf
            @method('PATCH')
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="name-{{ $row->id }}">Name <span class="txt-danger">*</span></label>
                    <input id="name-{{ $row->id }}" class="form-control form-control-sm" name="name" value="{{ $row->name }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="hex-{{ $row->id }}">Hex <span class="txt-danger">*</span></label>
                    <input id="hex-{{ $row->id }}" class="form-control form-control-sm" name="hex" value="{{ $row->hex }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="slug-{{ $row->id }}">Slug</label>
                    <input id="slug-{{ $row->id }}" class="form-control form-control-sm" name="slug" value="{{ $row->slug }}">
                </div>
                <div class="col-md-1">
                    <label class="form-label" for="order-{{ $row->id }}">Order</label>
                    <input id="order-{{ $row->id }}" class="form-control form-control-sm" name="sort_order" value="{{ $row->sort_order }}" inputmode="numeric">
                </div>
                <div class="col-md-2 text-nowrap">
                    <span class="d-inline-block rounded border align-middle me-1" style="width:14px;height:14px;background:{{ $row->hex }}"></span>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                </div>
            </div>
        </form>
    </td>
    <td>
        <span class="badge {{ $row->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
            {{ $row->is_active ? 'On the filter' : 'Switched off' }}
        </span>
    </td>
    <td class="text-nowrap">
        <form method="POST" action="{{ route('admin.catalog.colours.toggle', $row) }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm {{ $row->is_active ? 'btn-outline-danger' : 'btn-success' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
    </td>
</tr>
