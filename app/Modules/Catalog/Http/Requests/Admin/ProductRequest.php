<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Closure;
use Florex\Catalog\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A product.
 *
 * No price here, deliberately: the price lives on the **variant**, and a
 * product-level price field would be a second answer to "what does this cost".
 *
 * `contains` is the prototype's "what's in the bouquet" list, stored as a JSON
 * array. The form offers a textarea, one line per item, because an admin
 * writing "12 red roses" should not have to understand JSON - and a malformed
 * array reaching the cast is a 500 on a shop page.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug', ''));
        $name = trim((string) $this->input('name', ''));

        $this->merge([
            // Derived before validation, so a second "Red Roses" is a field
            // message on the slug rather than a 500 from the unique index.
            'slug' => $slug !== '' ? $slug : Str::slug($name),
        ]);

        /*
         * The colour form posts one empty `colours[]` so that "no colours" is
         * a real submission rather than an absent field - absent means "leave
         * them alone", which would make clearing every colour impossible. The
         * placeholder is dropped here, before `colours.*` tries to validate ''
         * as an integer.
         */
        if ($this->has('colours')) {
            $this->merge([
                'colours' => array_values(array_filter(
                    (array) $this->input('colours'),
                    fn (mixed $id): bool => $id !== '' && $id !== null
                )),
            ]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // A category that has sub-categories needs one of those instead.
            'category_id' => ['required', 'integer', 'exists:categories,id', $this->leafCategory()],
            'name' => ['required', 'string', 'min:2', 'max:180'],
            'slug' => [
                'required', 'string', 'max:200', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($this->route('product')),
            ],
            // FLO-<TYPE>-<NNN>, the project's SKU convention. Enforced because
            // the client's stock sheets are keyed on it.
            'sku' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9]+(-[A-Z0-9]+)*$/',
                Rule::unique('products', 'sku')->ignore($this->route('product')),
            ],
            'short_description' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            // Percent as typed, up to two decimals. Default 0 - no rate is assumed.
            'tax_rate' => ['nullable', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'min:0', 'max:100'],
            // The main desktop image is required when the product is created.
            'main_desktop_file' => ImageStore::rules($this->route('product') === null),
            'main_mobile_file' => ImageStore::rules(),
            'care_instructions' => ['nullable', 'string', 'max:5000'],
            'contains' => ['nullable', 'string', 'max:2000'],
            'colours' => ['nullable', 'array'],
            'colours.*' => ['integer', 'exists:colours,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Please choose a category - every product belongs to one.',
            'category_id.exists' => 'That category no longer exists.',
            'name.required' => 'Please name the product.',
            'slug.unique' => 'Another product already uses that slug.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens, e.g. red-roses-bunch.',
            'sku.required' => 'Please enter a SKU, e.g. FLO-ROSE-010.',
            'sku.regex' => 'A SKU is uppercase letters, numbers and hyphens, e.g. FLO-ROSE-010.',
            'sku.unique' => 'Another product already uses that SKU.',
            'colours.*.exists' => 'One of the colours chosen no longer exists.',
            'short_description.required' => 'Please add a short description - one line about the product.',
            'tax_rate.regex' => 'Tax rate is a percentage, e.g. 0, 5 or 12.5.',
            'tax_rate.max' => 'Tax rate cannot be over 100%.',
            ...ImageStore::messages('main_desktop_file', 'Main desktop image'),
            ...ImageStore::messages('main_mobile_file', 'Main mobile image'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'category_id' => (int) $validated['category_id'],
            'name' => trim((string) $validated['name']),
            'slug' => (string) $validated['slug'],
            'sku' => strtoupper((string) $validated['sku']),
        ];

        if (array_key_exists('tax_rate', $validated)) {
            $attributes['tax_rate_bp'] = (int) round(((float) ($validated['tax_rate'] ?? 0)) * 100);
        }

        foreach (['short_description', 'description', 'care_instructions'] as $optional) {
            if (array_key_exists($optional, $validated)) {
                $attributes[$optional] = $validated[$optional];
            }
        }

        if (array_key_exists('contains', $validated)) {
            $attributes['contains'] = $this->containsList();
        }

        if (array_key_exists('sort_order', $validated)) {
            $attributes['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        }

        // Intersected, not spread: an unchecked box submits nothing, and a
        // spread would read "absent" as false and take a product off the shop
        // on an unrelated edit.
        foreach (['is_featured', 'is_active'] as $flag) {
            if (array_key_exists($flag, $validated)) {
                $attributes[$flag] = $this->boolean($flag);
            }
        }

        return $attributes;
    }

    /**
     * The chosen colour ids, or **null** when the form carried no colour field
     * at all.
     *
     * The distinction matters: null leaves the product's colour tags alone,
     * while an empty array clears them. SaveProductAction relies on it, so a
     * screen that does not show colours cannot wipe them.
     *
     * @return array<int, int>|null
     */
    public function colourIds(): ?array
    {
        if (! $this->has('colours')) {
            return null;
        }

        /** @var array<int, mixed> $colours */
        $colours = $this->validated()['colours'] ?? [];

        return array_values(array_unique(array_map('intval', $colours)));
    }

    /**
     * One line per item, blank lines dropped.
     *
     * @return array<int, string>
     */
    private function containsList(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) ($this->validated()['contains'] ?? '')) ?: [];

        return array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));
    }

    public function mainDesktopImage(): ?UploadedFile
    {
        $file = $this->file('main_desktop_file');

        return $file instanceof UploadedFile ? $file : null;
    }

    public function mainMobileImage(): ?UploadedFile
    {
        $file = $this->file('main_mobile_file');

        return $file instanceof UploadedFile ? $file : null;
    }

    /**
     * A product sits in the most specific category: when a category has
     * sub-categories, one of them must be chosen.
     */
    private function leafCategory(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $category = Category::query()->withCount('children')->find((int) $value);

            if ($category !== null && $category->children_count > 0) {
                $fail("{$category->name} has sub-categories - choose one of them.");
            }
        };
    }
}
