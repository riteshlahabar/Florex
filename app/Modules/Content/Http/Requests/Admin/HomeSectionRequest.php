<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A homepage section. Its type is chosen when it is added and fixed after:
 * the settings of a carousel mean nothing to a banner slider, so changing
 * type would leave a config the new type cannot read.
 */
class HomeSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    public function sectionType(): HomeSectionType
    {
        $section = $this->route('section');

        return $section instanceof HomeSection
            ? $section->type
            : (HomeSectionType::tryFrom((string) $this->input('type')) ?? HomeSectionType::RichText);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => $this->route('section') instanceof HomeSection ? ['prohibited'] : ['required', Rule::enum(HomeSectionType::class)],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
            ...HomeSectionFields::rules($this->sectionType()),
            // Image fields are uploaded, not picked: image_files[field] / remove_images[field].
            'image_files' => ['nullable', 'array'],
            'image_files.*' => ImageStore::rules(),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Choose what kind of section this is.',
            'type.prohibited' => 'A section\'s type cannot be changed. Add a new section instead.',
            'config.*.integer' => 'This must be a whole number.',
            'config.*.max' => 'This is too long, or the number is too large.',
            'config.selection.required' => 'Choose which items this section shows.',
            'config.banner_ids.*.exists' => 'One of those banners no longer exists.',
            'image_files.*.image' => 'The image must be a JPG, PNG or WebP file.',
            'image_files.*.mimes' => 'The image must be a JPG, PNG or WebP file.',
            'image_files.*.extensions' => 'The image must be a JPG, PNG or WebP file.',
            'image_files.*.max' => 'The image can be up to 4 MB.',
            'config.category_ids.*.exists' => 'One of those categories no longer exists.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $missing = array_diff($this->skus(), array_keys($this->productIdsBySku()));

            if ($validator->errors()->isEmpty() && $missing !== []) {
                $validator->errors()->add('config.product_skus', 'No product has the SKU '.implode(', ', $missing).'.');
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function sectionAttributes(): array
    {
        $type = $this->sectionType();
        $bySku = $this->productIdsBySku();

        return [
            'type' => $type,
            'title' => $this->validated('title'),
            'subtitle' => $this->validated('subtitle'),
            'sort_order' => (int) ($this->validated('sort_order') ?? 0),
            'is_active' => $this->boolean('is_active'),
            'config' => HomeSectionFields::toConfig(
                $type,
                (array) ($this->validated('config') ?? []),
                array_values(array_filter(array_map(fn (string $sku): ?int => $bySku[$sku] ?? null, $this->skus()))),
            ),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function skus(): array
    {
        $raw = (string) ($this->input('config.product_skus') ?? '');

        return array_values(array_unique(array_filter(array_map(
            fn (string $sku): string => strtoupper(trim($sku)),
            preg_split('/[\s,]+/', $raw) ?: [],
        ))));
    }

    /**
     * @return array<string, int>
     */
    private function productIdsBySku(): array
    {
        return app(ProductAdminRepository::class)->idsBySku($this->skus());
    }
}
