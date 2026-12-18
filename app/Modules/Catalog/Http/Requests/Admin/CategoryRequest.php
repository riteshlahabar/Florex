<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use App\Support\Images\ImageStore;
use Florex\Catalog\Data\CategoryNames;
use Florex\Catalog\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A top-level category; SubCategoryRequest adds the parent.
 *
 * **The slug is derived before validation**, and a name already used by another
 * category or sub-category is a message on the name field.
 *
 * **A parent is refused here**, so a category on this screen can never be
 * placed under itself, under its own sub-categories or under another category.
 */
class CategoryRequest extends FormRequest
{
    use DerivesSlug;

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->deriveSlug($this->names(), 'name', $this->routeParameter());
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120',
                $this->uniqueName($this->names(), $this->routeParameter(), $this->nameTaken())],
            'slug' => [
                'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($this->category()),
            ],
            'parent_id' => ['prohibited'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image_file' => ImageStore::rules(required: $this->category() === null),
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:65535'],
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
            'slug.required' => 'Please use a name with English letters or numbers.',
            'slug.regex' => 'Please use a name with English letters or numbers.',
            'slug.unique' => 'Another category already has that name.',
            'name.required' => 'Please name the category.',
            'parent_id.prohibited' => 'A main category has no parent. Use the Sub-categories screen instead.',
            'sort_order.required' => 'Please enter a sort order.',
            'sort_order.integer' => 'Sort order is a whole number.',
            ...ImageStore::messages('image_file', 'Category image'),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [$this->showSlugErrorsOn('name')];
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
     * A main category shares its name with no other category, main or sub.
     */
    protected function names(): UniqueName
    {
        return CategoryNames::under(null);
    }

    protected function nameTaken(): string
    {
        return 'Another category or sub-category already has that name.';
    }

    /**
     * The route parameter holding the category being edited.
     */
    protected function routeParameter(): string
    {
        return 'category';
    }

    /**
     * The category being edited, null when adding one.
     */
    protected function category(): ?Category
    {
        $category = $this->route($this->routeParameter());

        return $category instanceof Category ? $category : null;
    }
}
