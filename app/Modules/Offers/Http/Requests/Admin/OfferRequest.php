<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use App\Support\Dates;
use App\Support\Images\ImageStore;
use App\Support\Rules\IstDateTime;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An offer collection - a page of products under one banner.
 *
 * A manual pick is typed as **SKUs**, the key staff already use, and each one
 * must exist: a typo'd SKU is a field message naming it, not a product that
 * silently never appears.
 */
class OfferRequest extends FormRequest
{
    use DerivesSlug;

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->deriveSlug($this->names(), 'title', 'offer');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:255',
                $this->uniqueName($this->names(), 'offer', 'Another offer already has that title.')],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::unique('offers', 'slug')->ignore($this->route('offer'))],
            'banner_file' => ImageStore::rules(),
            'remove_banner' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:5000'],
            'selection_type' => ['required', Rule::enum(OfferSelectionType::class)],
            'skus' => ['nullable', 'required_if:selection_type,manual', 'string', 'max:5000'],
            'category_ids' => ['nullable', 'required_if:selection_type,category', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'starts_at' => ['nullable', new IstDateTime],
            'ends_at' => ['nullable', new IstDateTime],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [$this->showSlugErrorsOn('title')];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'Please use a title with English letters or numbers.',
            'slug.regex' => 'Please use a title with English letters or numbers.',
            'slug.unique' => 'Another offer already has that title.',
            'title.required' => 'Please give the offer a title.',
            ...ImageStore::messages('banner_file', 'Banner image'),
            'selection_type.required' => 'Choose which products the offer shows.',
            'skus.required_if' => 'List the SKUs of the products in this offer.',
            'category_ids.required_if' => 'Choose at least one category.',
            'category_ids.*.exists' => 'One of those categories no longer exists.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $missing = array_diff($this->skuList(), array_keys($this->productIdsBySku()));

            if ($this->input('selection_type') === OfferSelectionType::Manual->value && $missing !== []) {
                $validator->errors()->add('skus', 'No product has the SKU '.implode(', ', $missing).'.');
            }

            if ($this->filled('starts_at') && $this->filled('ends_at')
                && Dates::parseDateTime((string) $this->input('ends_at'))
                    ->lessThanOrEqualTo(Dates::parseDateTime((string) $this->input('starts_at')))) {
                $validator->errors()->add('ends_at', 'The offer has to end after it starts.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function offerAttributes(): array
    {
        return [
            'title' => trim((string) $this->validated('title')),
            'slug' => (string) $this->validated('slug'),
            'description' => $this->validated('description'),
            'selection_type' => OfferSelectionType::from((string) $this->validated('selection_type')),
            'starts_at' => $this->filled('starts_at') ? Dates::parseDateTime((string) $this->validated('starts_at')) : null,
            'ends_at' => $this->filled('ends_at') ? Dates::parseDateTime((string) $this->validated('ends_at')) : null,
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    private function names(): UniqueName
    {
        return new UniqueName(Offer::class, 'title');
    }

    /**
     * In the order typed, which is the order the offer page shows them.
     *
     * @return array<int, int>
     */
    public function productIds(): array
    {
        $bySku = $this->productIdsBySku();

        return array_values(array_filter(array_map(fn (string $sku): ?int => $bySku[$sku] ?? null, $this->skuList())));
    }

    /**
     * @return array<int, int>
     */
    public function categoryIds(): array
    {
        return array_map('intval', (array) ($this->validated('category_ids') ?? []));
    }

    /**
     * @return array<int, string>
     */
    private function skuList(): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (string $sku): string => strtoupper(trim($sku)),
            preg_split('/[\s,]+/', (string) $this->input('skus', '')) ?: [],
        ))));
    }

    /**
     * @return array<string, int>
     */
    private function productIdsBySku(): array
    {
        return app(ProductAdminRepository::class)->idsBySku($this->skuList());
    }
}
