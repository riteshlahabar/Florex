<?php

declare(strict_types=1);

namespace Florex\Catalog\Http\Requests;

use Florex\Catalog\Data\ProductFilters;
use Florex\Catalog\Enums\ProductSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The shop filter set, validated and then handed over as a typed object.
 *
 * `sort` is validated strictly rather than silently falling back. The enum does
 * fall back - a hand-edited query string on the web must not 500 - but an app
 * sending an unknown sort has a bug, and answering 422 surfaces it instead of
 * quietly returning a differently ordered page.
 */
class ProductIndexRequest extends FormRequest
{
    /**
     * Browsing is public - a customer sees the catalogue before signing in.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_column(ProductSort::cases(), 'value'))],
            'category' => ['nullable', 'string', 'max:160'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'colour_ids' => ['nullable', 'array', 'max:20'],
            'colour_ids.*' => ['integer', 'exists:colours,id'],
            'available_only' => ['nullable', 'boolean'],
            'min_paise' => ['nullable', 'integer', 'min:0'],
            'max_paise' => ['nullable', 'integer', 'min:0', 'gte:min_paise'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.$this->maxPerPage()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sort.in' => 'That is not a sort option. Use one of: '.implode(', ', array_column(ProductSort::cases(), 'value')).'.',
            'category_id.exists' => 'That category no longer exists.',
            'colour_ids.*.exists' => 'One of those colours no longer exists.',
            'max_paise.gte' => 'The maximum price cannot be below the minimum.',
            'per_page.max' => 'You may request at most '.$this->maxPerPage().' products per page.',
        ];
    }

    /**
     * The typed filter set the Action expects. Built from validated input only,
     * so nothing unvalidated reaches the repository.
     */
    public function filters(): ProductFilters
    {
        return ProductFilters::fromRequest($this->validated(), $this->perPage());
    }

    /**
     * A category given by slug, which is how the storefront links to one.
     * Descendant expansion is the Action's job, so the slug resolves to the
     * Category object rather than to an id.
     */
    public function categorySlug(): ?string
    {
        $slug = $this->validated('category');

        return is_string($slug) && $slug !== '' ? $slug : null;
    }

    private function perPage(): int
    {
        $requested = $this->validated('per_page');

        return is_numeric($requested)
            ? (int) $requested
            : (int) config('api.pagination.per_page', 20);
    }

    private function maxPerPage(): int
    {
        return (int) config('api.pagination.max_per_page', 60);
    }
}
