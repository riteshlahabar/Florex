<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * A flower colour.
 *
 * `colourAttributes()` **intersects** rather than spreads the validated array,
 * for the reason PincodeRequest records: an unchecked checkbox submits nothing,
 * so a spread turns "field absent" into `false` and deactivates a colour on an
 * unrelated edit. Absent means unchanged.
 *
 * Named `colourAttributes`, not `attributes`: FormRequest::attributes() is
 * Laravel's hook for custom validation attribute names, and overriding it with
 * a different meaning breaks every message that uses one.
 */
class ColourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * The slug is derived **before** validation, not after.
     *
     * Deriving it afterwards leaves the `unique` rule validating the empty
     * field the admin left alone, so two colours both named "Red" would both
     * pass and the second insert would hit the unique index as a 500. Prepared
     * here, the collision is a field message on the slug - which also tells the
     * admin what actually clashed.
     */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug', ''));
        $name = trim((string) $this->input('name', ''));

        $this->merge([
            'slug' => $slug !== '' ? $slug : Str::slug($name),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'slug' => [
                'required', 'string', 'max:80', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                // The storefront filters by slug, so two colours sharing one
                // would make "which colour is this" depend on row order.
                Rule::unique('colours', 'slug')->ignore($this->route('colour')),
            ],
            // #rrggbb. The storefront prints this straight into a swatch's
            // style attribute, so anything else is a broken swatch at best.
            'hex' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Please name the colour.',
            'name.min' => 'A colour name needs at least 2 characters.',
            'slug.required' => 'Please enter a slug, or a name it can be made from.',
            'slug.regex' => 'A slug is lowercase letters, numbers and hyphens, e.g. deep-red.',
            'slug.unique' => 'Another colour already uses that slug.',
            'hex.required' => 'Please give the colour a hex code, e.g. #b4245c.',
            'hex.regex' => 'A hex code looks like #b4245c - a hash and six characters.',
            'sort_order.integer' => 'Sort order is a whole number.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function colourAttributes(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $attributes = [
            'name' => trim((string) $validated['name']),
            'slug' => (string) $validated['slug'],
            // Lowercased on the way in: the hex is searched as a string, and
            // '#B4245C' and '#b4245c' are the same colour.
            'hex' => strtolower((string) $validated['hex']),
        ];

        if (array_key_exists('sort_order', $validated)) {
            $attributes['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        }

        if (array_key_exists('is_active', $validated)) {
            $attributes['is_active'] = $this->boolean('is_active');
        }

        return $attributes;
    }
}
