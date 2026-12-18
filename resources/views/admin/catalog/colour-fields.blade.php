{{-- The fields a colour has, shared by the add card and the edit screen. --}}
<div class="row g-3">
    <x-admin.field name="name" label="Name" :required="true" col="col-md-4">
        <input id="name" class="form-control" name="name" value="{{ old('name', $colour?->name) }}" required
               aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-error">
    </x-admin.field>

    <x-admin.field name="hex" label="Colour" :required="true" col="col-md-2" help="Click to choose.">
        <input id="hex" class="form-control form-control-color w-100" type="color" name="hex"
               value="{{ old('hex', $colour?->hex ?? '#b4245c') }}" required
               aria-invalid="{{ $errors->has('hex') ? 'true' : 'false' }}" aria-describedby="hex-error">
    </x-admin.field>

    <x-admin.field name="sort_order" label="Sort order" col="col-md-2">
        <input id="sort_order" class="form-control" name="sort_order" inputmode="numeric"
               value="{{ old('sort_order', $colour?->sort_order ?? 0) }}"
               aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}" aria-describedby="sort_order-error">
    </x-admin.field>

    <div class="col-12">
        <div class="form-check form-switch">
            {{-- An unticked box submits nothing, so the hidden 0 is what switches it off. --}}
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
                   @checked(old('is_active', $colour?->is_active ?? true))>
            <label class="form-check-label" for="is_active">Active</label>
        </div>
    </div>
</div>
