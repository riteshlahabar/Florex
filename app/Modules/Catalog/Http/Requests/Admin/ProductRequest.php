<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use Florex\Catalog\Http\Requests\Admin\Concerns\ValidatesProductDetails;
use Florex\Catalog\Http\Requests\Admin\Concerns\ValidatesProductPhotos;
use Florex\Catalog\Http\Requests\Admin\Concerns\ValidatesVariantRows;
use Florex\Catalog\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A product, with its details, variants and photos (see the Concerns).
 *
 * No price on the product itself, deliberately: the price lives on the
 * **variant**, and a product-level price field would be a second answer to
 * "what does this cost".
 *
 * `contains` is the prototype's "what's in the bouquet" list, stored as a JSON
 * array. The form offers a textarea, one line per item, because an admin
 * writing "12 red roses" should not have to understand JSON - and a malformed
 * array reaching the cast is a 500 on a shop page.
 */
class ProductRequest extends FormRequest
{
    use DerivesSlug;
    use ValidatesProductDetails;
    use ValidatesProductPhotos;
    use ValidatesVariantRows;

    /** Whether the admin typed a page address, rather than leaving it to the name. */
    private bool $slugTyped = false;

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->slugTyped = filled($this->input('slug'));
        $this->deriveSlug($this->names(), 'name', 'product');
        $this->dropBlankVariantRows();
        $this->rememberChosenPhotos();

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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:180',
                $this->uniqueName($this->names(), 'product', 'Another product already has that name.')],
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
            'care_instructions' => ['nullable', 'string', 'max:5000'],
            'contains' => ['nullable', 'string', 'max:2000'],
            'colours' => ['nullable', 'array'],
            'colours.*' => ['integer', 'exists:colours,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            ...$this->detailRules(),
            ...$this->photoRules(),
            ...$this->variantRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            // A typed address shows its own error; a derived one shows it on the name.
            ...($this->slugTyped ? [] : [$this->showSlugErrorsOn('name')]),
            $this->refuseBackwardSchedule(...),
            $this->refuseTooManyPhotos(...),
            $this->refuseTooManyVariantPhotos(...),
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
            'slug.required' => 'Please use a name with English letters or numbers.',
            'slug.regex' => $this->slugTyped
                ? 'Use small letters, numbers and hyphens only, e.g. red-rose-bouquet.'
                : 'Please use a name with English letters or numbers.',
            'slug.unique' => $this->slugTyped ? 'Another product already has that page address.' : 'Another product already has that name.',
            'slug.max' => 'Please keep the page address under 200 characters.',
            'name.required' => 'Please name the product.',
            'sku.required' => 'Please enter a SKU, e.g. FLO-ROSE-010.',
            'sku.regex' => 'A SKU is uppercase letters, numbers and hyphens, e.g. FLO-ROSE-010.',
            'sku.unique' => 'Another product already uses that SKU.',
            'colours.*.exists' => 'One of the colours chosen no longer exists.',
            'short_description.required' => 'Please add a short description - one line about the product.',
            'tax_rate.regex' => 'Tax rate is a percentage, e.g. 0, 5 or 12.5.',
            'tax_rate.max' => 'Tax rate cannot be over 100%.',
            ...$this->detailMessages(),
            ...$this->photoMessages(),
            ...$this->variantMessages(),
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
            ...$this->detailAttributes($validated),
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

    private function names(): UniqueName
    {
        return new UniqueName(Product::class);
    }
}
