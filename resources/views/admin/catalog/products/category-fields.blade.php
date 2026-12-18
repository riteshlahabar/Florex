{{--
    The product's category. Categories are one flat level.

    $form             the product form's FormState
    $categoryOptions  CategoryRepository::productFormOptions()
--}}
@php($categoryId = (int) $form->old('category_id', $product?->category_id))

<x-admin.field :form="$form" name="category_id" label="Category" :required="true">
    <select id="category_id" class="form-select" name="category_id" required autocomplete="off"
            aria-invalid="{{ $form->hasError('category_id') ? 'true' : 'false' }}"
            aria-describedby="category_id-error">
        <option value="">Choose a category</option>
        @foreach ($categoryOptions as $id => $label)
            <option value="{{ $id }}" @selected($categoryId === $id)>{{ $label }}</option>
        @endforeach
    </select>
</x-admin.field>
