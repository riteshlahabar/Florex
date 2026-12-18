<?php

declare(strict_types=1);

namespace Florex\Offers\Http\Requests\Admin;

use App\Support\Admin\Concerns\DerivesSlug;
use App\Support\Admin\UniqueName;
use App\Support\Dates;
use App\Support\Images\ImageStore;
use App\Support\Rules\IstDateTime;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An offer collection - a page of products under one banner.
 *
 * Categories and products arrive as ids from the form's `OfferProductPicker`
 * (hidden `category_ids[]` / `product_ids[]`), and every id must still exist -
 * active or not, as an admin may line up a product before switching it on.
 * Hand-picked products keep the order chosen, which is the Offers page order.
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
            'product_ids' => ['nullable', 'required_if:selection_type,manual', 'array', 'max:200'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'category_ids' => ['nullable', 'required_if:selection_type,category', 'array', 'max:200'],
            'category_ids.*' => ['integer', 'distinct', 'exists:categories,id'],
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
            'product_ids.required_if' => 'Choose at least one product.',
            'product_ids.max' => 'Choose at most 200 products.',
            'product_ids.*.integer' => 'One of those products no longer exists.',
            'product_ids.*.distinct' => 'A product is chosen twice.',
            'product_ids.*.exists' => 'One of those products no longer exists.',
            'category_ids.max' => 'Choose at most 200 categories.',
            'category_ids.*.integer' => 'One of those categories no longer exists.',
            'category_ids.*.distinct' => 'A category is chosen twice.',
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
     * In the order chosen, which is the order the offer page shows them.
     *
     * @return array<int, int>
     */
    public function productIds(): array
    {
        return array_map('intval', (array) ($this->validated('product_ids') ?? []));
    }

    /**
     * @return array<int, int>
     */
    public function categoryIds(): array
    {
        return array_map('intval', (array) ($this->validated('category_ids') ?? []));
    }
}
