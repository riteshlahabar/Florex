{{--
    Category and Sub-category of a product. Only one id is stored: the
    sub-category when there is one, otherwise the category (ProductRequest).

    Every sub-category is in the page, grouped by its category, and the script
    keeps the chosen category's only. Without the script the groups still show
    which belongs to which, and the server refuses a pair that does not match.

    $form             the product form's FormState
    $categoryOptions  CategoryPathRepository::productOptions()
--}}
@php($current = $product?->category)
@php($categoryId = (int) $form->old('category_id', $current?->root()->id))
@php($subCategoryId = (int) $form->old('subcategory_id', $current?->id))
@php($needsSub = in_array($categoryId, array_column($categoryOptions['subCategories'], 'parent'), true))

<x-admin.field :form="$form" name="category_id" label="Category" :required="true">
    <select id="category_id" class="form-select" name="category_id" required autocomplete="off"
            aria-invalid="{{ $form->hasError('category_id') ? 'true' : 'false' }}"
            aria-describedby="category_id-error">
        <option value="">Choose a category</option>
        @foreach ($categoryOptions['categories'] as $id => $label)
            <option value="{{ $id }}" @selected($categoryId === $id)>{{ $label }}</option>
        @endforeach
    </select>
</x-admin.field>

<x-admin.field :form="$form" name="subcategory_id">
    <label class="form-label" for="subcategory_id">
        Sub-category <span class="txt-danger" id="subcategory-required" @if (! $needsSub) hidden @endif>*</span>
    </label>
    {{-- A disabled select submits nothing; this says the form has the field. --}}
    <input type="hidden" name="subcategory_id" value="">
    <select id="subcategory_id" class="form-select" name="subcategory_id" autocomplete="off" @required($needsSub)
            aria-invalid="{{ $form->hasError('subcategory_id') ? 'true' : 'false' }}"
            aria-describedby="subcategory_id-error">
        <option value="">Choose a sub-category</option>
        @foreach ($categoryOptions['categories'] as $parentId => $parentLabel)
            @php($children = array_filter($categoryOptions['subCategories'], fn (array $sub): bool => $sub['parent'] === $parentId))
            @if ($children !== [])
                <optgroup label="{{ $parentLabel }}" data-parent="{{ $parentId }}">
                    @foreach ($children as $id => $sub)
                        <option value="{{ $id }}" @selected($subCategoryId === $id)>{{ $sub['label'] }}</option>
                    @endforeach
                </optgroup>
            @endif
        @endforeach
    </select>
</x-admin.field>

<script>
    (function () {
        const category = document.getElementById('category_id');
        const sub = document.getElementById('subcategory_id');
        const star = document.getElementById('subcategory-required');
        const groups = Array.from(sub.querySelectorAll('optgroup'));

        function sync() {
            const chosen = sub.value;
            const group = groups.find((each) => each.dataset.parent === category.value);
            const options = group ? Array.from(group.children) : [];
            const placeholder = category.value && !group ? 'No sub-categories' : 'Choose a sub-category';

            sub.replaceChildren(new Option(placeholder, ''), ...options.map((option) => option.cloneNode(true)));
            sub.value = options.some((option) => option.value === chosen) ? chosen : '';
            sub.disabled = !group;
            sub.required = Boolean(group);
            star.hidden = !group;
        }

        category.addEventListener('change', sync);
        sync();
    })();
</script>
