{{-- The category form fields. $category is null when adding. --}}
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
<div class="col-12"><h6 class="mb-0">Search engines <small class="f-light">(optional)</small></h6></div>
<x-admin.field name="meta_title" label="Page title" help="Shown in the browser tab and in search results. Blank uses the name.">
    <input id="meta_title" class="form-control" name="meta_title" maxlength="255" value="{{ old('meta_title', $category?->meta_title) }}"
           aria-invalid="{{ $errors->has('meta_title') ? 'true' : 'false' }}"
           aria-describedby="meta_title-error">
</x-admin.field>
<x-admin.field name="meta_description" label="Page description" help="One or two lines shown under the title in search results.">
    <input id="meta_description" class="form-control" name="meta_description" maxlength="255"
           value="{{ old('meta_description', $category?->meta_description) }}"
           aria-invalid="{{ $errors->has('meta_description') ? 'true' : 'false' }}"
           aria-describedby="meta_description-error">
</x-admin.field>
<x-admin.field name="seo_text" label="Text under the products" col="col-12" help="Plain text at the bottom of the category page. Do not write prices: everyone can read it.">
    <textarea id="seo_text" class="form-control" name="seo_text" rows="6" maxlength="5000"
              aria-invalid="{{ $errors->has('seo_text') ? 'true' : 'false' }}"
              aria-describedby="seo_text-error">{{ old('seo_text', $category?->seo_text) }}</textarea>
</x-admin.field>
