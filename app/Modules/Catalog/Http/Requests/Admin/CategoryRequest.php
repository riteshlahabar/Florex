<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use App\Support\Images\ImageStore;
use Florex\Catalog\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A category. Categories are one flat level, so names are unique across all
 * of them.
 *
 * **The slug is derived before validation**, and a name already used by another
 * category is a message on the name field.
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
        $this->deriveSlug($this->names(), 'name', 'category');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120',
                $this->uniqueName($this->names(), 'category', 'Another category already has that name.')],
            'slug' => [
                'required', 'string', 'max:140', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('categories', 'slug')->ignore($this->category()),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'image_file' => ImageStore::rules(required: $this->category() === null),
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0', 'max:65535'],
            'show_in_menu' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'seo_text' => ['nullable', 'string', 'max:5000'],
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
            'sort_order.required' => 'Please enter a sort order.',
            'sort_order.integer' => 'Sort order is a whole number.',
            'meta_title.max' => 'Please keep the page title under 255 characters.',
            'meta_description.max' => 'Please keep the page description under 255 characters.',
            'seo_text.max' => 'Please keep the text under 5,000 characters.',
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

        foreach (['description', 'meta_title', 'meta_description', 'seo_text'] as $optional) {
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

    private function names(): UniqueName
    {
        return new UniqueName(Category::class);
    }

    /**
     * The category being edited, null when adding one.
     */
    private function category(): ?Category
    {
        $category = $this->route('category');

        return $category instanceof Category ? $category : null;
    }
}
