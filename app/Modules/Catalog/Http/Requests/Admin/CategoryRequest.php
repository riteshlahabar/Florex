<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Repositories\CategoryRepository;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A category.
 *
 * Two rules here are not cosmetic:
 *
 * **The slug is derived before validation**, so a second category named "Roses"
 * is a field message rather than a 500 from the unique index.
 *
 * **A category cannot be parented to itself or to one of its own descendants.**
 * That is a cycle, and `CategoryRepository::descendantIds()` - which is what
 * /category/{slug} uses to include children - would then walk a set that never
 * reaches the root. The picker already leaves these out; this is the check for a
 * submission that did not come from the picker.
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug', ''));
        $name = trim((string) $this->input('name', ''));
        $category = $this->route('category');

        // The form has no slug field: an edited category keeps its own, so a
        // rename never breaks a shop link; a new one gets one from its name.
        if ($slug === '') {
            $slug = $category instanceof Category ? $category->slug : Str::slug($name);
        }

        $this->merge([
            'slug' => $slug,
            // An empty <select> option is '', which would fail `exists` rather
            // than meaning "top level".
            'parent_id' => $this->input('parent_id') === '' ? null : $this->input('parent_id'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'slug' => [
                'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($this->route('category')),
            ],
            'parent_id' => [
                'nullable', 'integer', 'exists:categories,id',
                Rule::notIn($this->forbiddenParentIds()),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'image_file' => ImageStore::rules(),
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'show_in_menu' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please name the category.',
            'slug.required' => 'Please use a name with English letters or numbers.',
            'slug.regex' => 'Please use a name with English letters or numbers.',
            'slug.unique' => 'Another category already has that name.',
            'parent_id.exists' => 'That parent category no longer exists.',
            'parent_id.not_in' => 'A category cannot sit under itself or under one of its own sub-categories.',
            'sort_order.integer' => 'Sort order is a whole number.',
            ...ImageStore::messages('image_file', 'Category image'),
        ];
    }

    /**
     * The slug has no field on the form, so its message is shown on the name
     * it was made from.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $errors = $validator->errors();

                foreach ($errors->get('slug') as $message) {
                    $errors->add('name', $message);
                }

                $errors->forget('slug');
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function categoryAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'name' => trim((string) $validated['name']),
            'slug' => (string) $validated['slug'],
            'parent_id' => $validated['parent_id'] ?? null,
        ];

        foreach (['description', 'meta_title', 'meta_description'] as $optional) {
            if (array_key_exists($optional, $validated)) {
                $attributes[$optional] = $validated[$optional];
            }
        }

        if (array_key_exists('sort_order', $validated)) {
            $attributes['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        }

        // Intersected, not spread: an unchecked box submits nothing, and a
        // spread would read "absent" as false and hide a category from the
        // shop menu on an unrelated edit.
        foreach (['show_in_menu', 'is_active'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $attributes[$flag] = $this->boolean($flag);
            }
        }

        return $attributes;
    }

    /**
     * The category being edited plus every descendant of it.
     *
     * @return array<int, int>
     */
    private function forbiddenParentIds(): array
    {
        $category = $this->route('category');

        return $category instanceof Category
            ? app(CategoryRepository::class)->descendantIdsIncludingInactive($category)
            : [];
    }
}
