<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Rules\SafeLink;
use Florex\Catalog\Actions\CatalogLinkAction;
use Florex\Content\Enums\HomeSectionType;
use Illuminate\Validation\Validator;

/**
 * Each banner's own text on the banner slider form: title, subtitle, button
 * text and where the button goes - a product, a category, or another page
 * (a site path or an https address, SafeLink). Saved banners post
 * `banner_text[id][...]`, new uploads `new_banner_text[n][...]`, the n-th
 * one with the n-th file of `banner_files[]`.
 *
 * Button text and destination go together. A picked product or category is
 * saved as its page path, so the storefront and the API read `cta_link` as
 * before.
 *
 * @mixin HomeSectionRequest
 */
trait HomeSectionBannerTextRules
{
    /** @var array<string, string|null> resolved links, by entry key */
    private array $bannerLinks = [];

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function bannerTextRules(): array
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider) {
            return ['banner_text' => ['prohibited'], 'new_banner_text' => ['prohibited']];
        }

        $rules = ['banner_text' => ['nullable', 'array'], 'new_banner_text' => ['nullable', 'array', 'max:20']];
        foreach ($this->keptBannerIds() ?? [] as $id) {
            $rules += $this->entryRules("banner_text.{$id}");
        }

        return $rules + $this->entryRules('new_banner_text.*');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function entryRules(string $prefix): array
    {
        return [
            "{$prefix}.title" => ['nullable', 'string', 'max:255'],
            "{$prefix}.subtitle" => ['nullable', 'string', 'max:255'],
            "{$prefix}.cta_text" => ['nullable', 'string', 'max:60'],
            "{$prefix}.link_to" => ['nullable', 'in:product,category,other'],
            "{$prefix}.product_id" => ["exclude_unless:{$prefix}.link_to,product", 'nullable', 'integer'],
            "{$prefix}.category_id" => ["exclude_unless:{$prefix}.link_to,category", 'nullable', 'integer'],
            "{$prefix}.cta_link" => ["exclude_if:{$prefix}.link_to,product,category", 'nullable', 'string', 'max:255', new SafeLink],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function bannerTextMessages(): array
    {
        $messages = ['banner_text.prohibited' => 'Only a banner slider has banners.', 'new_banner_text.prohibited' => 'Only a banner slider has banners.'];
        foreach (['banner_text', 'new_banner_text'] as $list) {
            $messages += [
                "{$list}.*.title.max" => 'The title can be at most 255 characters.',
                "{$list}.*.subtitle.max" => 'The subtitle can be at most 255 characters.',
                "{$list}.*.cta_text.max" => 'The button text can be at most 60 characters.',
                "{$list}.*.link_to.in" => 'Choose a product, a category or another page.',
                "{$list}.*.product_id.integer" => 'Choose the product from the list.',
                "{$list}.*.category_id.integer" => 'Choose the category from the list.',
                "{$list}.*.cta_link.max" => 'The link can be at most 255 characters.',
            ];
        }

        return $messages;
    }

    /**
     * Button text and destination together, and a picked product or category
     * that still exists.
     */
    protected function checkBannerTexts(Validator $validator): void
    {
        if ($this->sectionType() !== HomeSectionType::HeroSlider) {
            return;
        }

        $entries = [];
        foreach ($this->keptBannerIds() ?? [] as $id) {
            $entries["banner_text.{$id}"] = (array) $this->input("banner_text.{$id}", []);
        }
        foreach ((array) $this->input('new_banner_text', []) as $index => $entry) {
            $entries["new_banner_text.{$index}"] = (array) $entry;
        }

        foreach ($entries as $key => $entry) {
            $this->checkBannerButton($validator, $key, $entry);
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function checkBannerButton(Validator $validator, string $key, array $entry): void
    {
        $linkTo = (string) ($entry['link_to'] ?? 'other');
        $field = match ($linkTo) {
            'product' => 'product_id',
            'category' => 'category_id',
            default => 'cta_link',
        };
        if ($validator->errors()->has("{$key}.{$field}") || $validator->errors()->has("{$key}.cta_text")) {
            return;
        }

        $value = trim((string) ($entry[$field] ?? ''));
        $link = $value === '' ? null : $value;
        if ($link !== null && $field !== 'cta_link') {
            $link = app(CatalogLinkAction::class)->handle($linkTo, (int) $value)['link'] ?? null;
            if ($link === null) {
                $validator->errors()->add("{$key}.{$field}", "That {$linkTo} no longer exists. Choose another.");

                return;
            }
        }

        $hasText = trim((string) ($entry['cta_text'] ?? '')) !== '';
        if ($hasText && $link === null) {
            $validator->errors()->add("{$key}.{$field}", match ($linkTo) {
                'product' => 'Choose the product the button opens.',
                'category' => 'Choose the category the button opens.',
                default => 'Enter where the button goes, e.g. /shop.',
            });
        } elseif (! $hasText && $link !== null) {
            $validator->errors()->add("{$key}.cta_text", 'Enter the button text, or clear where it goes.');
        }

        $this->bannerLinks[$key] = $link;
    }

    /**
     * Each kept saved banner's text, by banner id; null when not posted.
     *
     * @return array<int, array{title: string|null, subtitle: string|null, cta_text: string|null, cta_link: string|null}>
     */
    public function bannerTexts(): array
    {
        $texts = [];
        foreach ($this->keptBannerIds() ?? [] as $id) {
            if ($this->has("banner_text.{$id}")) {
                $texts[$id] = $this->bannerText("banner_text.{$id}");
            }
        }

        return $texts;
    }

    /**
     * The new uploads' text, in the order of `banner_files[]`.
     *
     * @return array<int, array{title: string|null, subtitle: string|null, cta_text: string|null, cta_link: string|null}>
     */
    public function newBannerTexts(): array
    {
        return array_values(array_map(
            fn (int|string $index): array => $this->bannerText("new_banner_text.{$index}"),
            array_keys((array) $this->input('new_banner_text', [])),
        ));
    }

    /**
     * @return array{title: string|null, subtitle: string|null, cta_text: string|null, cta_link: string|null}
     */
    private function bannerText(string $key): array
    {
        $text = fn (string $field): ?string => ($value = trim((string) $this->input("{$key}.{$field}", ''))) === '' ? null : $value;

        return [
            'title' => $text('title'),
            'subtitle' => $text('subtitle'),
            'cta_text' => $text('cta_text'),
            'cta_link' => $this->bannerLinks[$key] ?? null,
        ];
    }
}
