{{-- The fields a category and a sub-category share. $category is null when adding. --}}
<x-admin.field name="name" label="Name" :required="true">
    <input id="name" class="form-control" name="name" value="{{ old('name', $category?->name) }}"
           aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
           aria-describedby="name-error" required>
</x-admin.field>

<x-admin.field name="sort_order" label="Sort order" :required="true" col="col-md-2">
    <input id="sort_order" class="form-control" name="sort_order" inputmode="numeric"
           value="{{ old('sort_order', $category?->sort_order ?? 0) }}"
           aria-invalid="{{ $errors->has('sort_order') ? 'true' : 'false' }}"
           aria-describedby="sort_order-error" required>
</x-admin.field>

<x-admin.image-upload name="image" label="Category image" :required="true" :current="$category?->image" col="col-12" />

<div class="col-12">
    <div class="form-check form-switch">
        {{-- An unticked box submits nothing, so the hidden 0 is what switches it off. --}}
        <input type="hidden" name="is_active" value="0">
        <input class="form-check-input" id="is_active" type="checkbox" role="switch" name="is_active" value="1"
               @checked(old('is_active', $category?->is_active ?? true))>
        <label class="form-check-label" for="is_active">Live in the shop</label>
    </div>
</div>
