<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use Florex\Catalog\Repositories\Admin\ProductAdminRepository;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Support\HomeSectionFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A homepage section. Its type is chosen when it is added and fixed after:
 * the settings of a carousel mean nothing to a banner slider, so changing
 * type would leave a config the new type cannot read.
 *
 * There is no order field: a new section goes last and the list's arrows
 * move it. A banner slider carries its own banners (HomeSectionBannerRules).
 */
class HomeSectionRequest extends FormRequest
{
    use HomeSectionBannerRules;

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
            'is_active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
            ...HomeSectionFields::rules($this->sectionType()),
            // Image fields are uploaded, not picked: image_files[field] / remove_images[field].
            'image_files' => ['nullable', 'array'],
            'image_files.*' => ImageStore::rules(),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['nullable', 'boolean'],
            ...$this->bannerRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // First: a specific message must come before the config.* ones, the first match wins.
            ...$this->bannerMessages(),
            'config.category_ids.*.integer' => 'Choose categories from the list.',
            'config.category_ids.*.exists' => 'One of those categories no longer exists. Reload the page and choose again.',
            'type.required' => 'Choose what kind of section this is.',
            'type.prohibited' => 'A section\'s type cannot be changed. Add a new section instead.',
            'title.max' => 'The title can be at most 255 characters.',
            'subtitle.max' => 'The subtitle can be at most 255 characters.',
            'config.*.integer' => 'This must be a whole number.',
            'config.*.min' => 'This cannot be less than 0.',
            'config.*.string' => 'This must be text.',
            'config.*.in' => 'Choose one of the listed options.',
            'config.*.max' => 'This is too long, or the number is too large.',
            'config.selection.required' => 'Choose which items this section shows.',
            ...ImageStore::messages('image_files.*', 'The image'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $missing = array_diff($this->skus(), array_keys($this->productIdsBySku()));

            if ($validator->errors()->isEmpty() && $missing !== []) {
                $validator->errors()->add('config.product_skus', 'No product has the SKU '.implode(', ', $missing).'.');
            }

            $this->checkBannerCount($validator);
            $this->rememberChosenBanners($validator);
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
            'is_active' => $this->boolean('is_active'),
            'config' => HomeSectionFields::toConfig(
                $type,
                (array) ($this->validated('config') ?? []),
                array_values(array_filter(array_map(fn (string $sku): ?int => $bySku[$sku] ?? null, $this->skus()))),
            ),
        ];
    }

    /**
     * @return array<string, UploadedFile>
     */
    public function imageUploads(): array
    {
        return array_filter((array) $this->file('image_files', []), fn (mixed $file): bool => $file instanceof UploadedFile);
    }

    /**
     * @return array<string, bool>
     */
    public function imageRemovals(): array
    {
        return array_map(fn (mixed $flag): bool => (bool) $flag, (array) $this->input('remove_images', []));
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
