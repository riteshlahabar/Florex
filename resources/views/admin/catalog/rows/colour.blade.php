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
            <div class="row">
                <div class="field">
                    <label for="name-{{ $row->id }}">Name <span class="req">*</span></label>
                    <input id="name-{{ $row->id }}" name="name" value="{{ $row->name }}" required>
                </div>
                <div class="field">
                    <label for="hex-{{ $row->id }}">Hex <span class="req">*</span></label>
                    <input id="hex-{{ $row->id }}" name="hex" value="{{ $row->hex }}" required>
                </div>
                <div class="field">
                    <label for="slug-{{ $row->id }}">Slug</label>
                    <input id="slug-{{ $row->id }}" name="slug" value="{{ $row->slug }}">
                </div>
                <div class="field" style="flex:0 1 90px">
                    <label for="order-{{ $row->id }}">Order</label>
                    <input id="order-{{ $row->id }}" name="sort_order" value="{{ $row->sort_order }}" inputmode="numeric">
                </div>
            </div>
            <span class="swatch" style="background:{{ $row->hex }}"></span>
            <button type="submit">Save</button>
        </form>
    </td>
    <td>
        <span class="pill {{ $row->is_active ? 'on' : 'off' }}">
            {{ $row->is_active ? 'On the filter' : 'Switched off' }}
        </span>
    </td>
    <td>
        <form method="POST" action="{{ route('admin.catalog.colours.toggle', $row) }}" class="inline">
            @csrf
            <button type="submit" class="{{ $row->is_active ? 'no' : 'go' }}">
                {{ $row->is_active ? 'Switch off' : 'Switch on' }}
            </button>
        </form>
    </td>
</tr>
