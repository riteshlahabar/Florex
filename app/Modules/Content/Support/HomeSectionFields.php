<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use App\Support\Html\SafeHtml;
use App\Support\Rules\PublicImagePath;
use App\Support\Rules\SafeLink;
use Florex\Catalog\Data\CategorySelection;
use Florex\Content\Enums\HomeSectionType;

/**
 * The editable settings of each home section type, and how they become the
 * `config` JSON that `ResolveHomeSectionsAction` and the section partials read.
 *
 * One place on purpose. The keys written here are the keys the resolver
 * reads; the seeded offers once resolved to nothing because a writer and a
 * reader disagreed on a single key. A section's config is never typed as raw
 * JSON in the panel - each type gets named fields.
 */
final class HomeSectionFields
{
    /** Banner slider autoplay: seconds per slide. */
    public const MIN_SECONDS = 2;

    public const MAX_SECONDS = 30;

    public const DEFAULT_SECONDS = 5;

    /**
     * field => [label, kind, help]
     *
     * @return array<string, array{0: string, 1: string, 2?: string}>
     */
    public static function for(HomeSectionType $type): array
    {
        return match ($type) {
            HomeSectionType::HeroSlider => [
                'seconds_per_slide' => ['Seconds per slide', 'seconds', 'From 2 to 30. Each banner shows this long before the next.'],
            ],
            HomeSectionType::CategoryGrid => [
                'columns' => ['Tiles per row', 'int'],
                'category_ids' => ['Categories', 'categories', 'Tick the categories to show; ticked ones show in the order listed. None ticked shows every menu category.'],
            ],
            HomeSectionType::ProductCarousel => [
                // The shared catalog picker: mode, categories and products (HomeCarouselPicker).
                'selection' => ['Products shown', 'catalog'],
                'limit' => ['How many', 'int'],
            ],
            HomeSectionType::CtaStrip => [
                'text' => ['Text', 'textarea'],
                'button_label' => ['Button label', 'text'],
                'button_link' => ['Button link', 'link'],
                'background_image' => ['Background image', 'image'],
            ],
            HomeSectionType::Testimonials => [
                'selection' => ['Reviews', 'testimonials'],
                'limit' => ['How many', 'int'],
                'review_ids' => ['Review ids', 'text', 'Hand-picked only, comma separated. Only approved reviews show.'],
            ],
            HomeSectionType::RichText => [
                'body' => ['Body', 'html', 'Simple HTML. Scripts and styles are removed on save.'],
            ],
            HomeSectionType::FaqList => [
                'intro_title' => ['Side card heading', 'text'],
                'intro_text' => ['Side card text', 'textarea'],
                'limit' => ['How many on the homepage', 'int', 'The first active questions below, in this order. The FAQ page shows them all.'],
            ],
        };
    }

    /**
     * Rules for the `config.*` inputs of a type.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(HomeSectionType $type): array
    {
        $rules = [];

        foreach (self::for($type) as $field => [, $kind]) {
            $rules["config.{$field}"] = match ($kind) {
                'int' => ['nullable', 'integer', 'min:0', 'max:60'],
                'seconds' => ['required', 'integer', 'min:'.self::MIN_SECONDS, 'max:'.self::MAX_SECONDS],
                'categories' => ['nullable', 'array'],
                'catalog' => ['required', 'in:featured,newest,seasonal,popular,best_selling,offer,manual,category'],
                'testimonials' => ['required', 'in:auto_by_rating,manual'],
                'link' => ['nullable', 'string', 'max:255', new SafeLink],
                'image' => ['nullable', new PublicImagePath],
                'textarea' => ['nullable', 'string', 'max:2000'],
                'html' => ['nullable', 'string', 'max:50000'],
                default => ['nullable', 'string', 'max:1000'],
            };

            if ($kind === 'categories') {
                $rules["config.{$field}.*"] = ['integer', 'exists:categories,id'];
            }

            if ($kind === 'catalog') {
                $rules += [
                    'config.category_ids' => ['nullable', 'array', 'required_if:config.selection,category'],
                    'config.category_ids.*' => ['integer', 'exists:categories,id'],
                    'config.product_ids' => ['nullable', 'array', 'required_if:config.selection,manual'],
                    'config.product_ids.*' => ['integer', 'exists:products,id'],
                ];
            }
        }

        return $rules;
    }

    /**
     * Submitted fields to stored config.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function toConfig(HomeSectionType $type, array $input): array
    {
        $ints = fn (string $key): array => array_values(array_map('intval', (array) ($input[$key] ?? [])));
        $int = fn (string $key, int $default): int => isset($input[$key]) && $input[$key] !== '' ? (int) $input[$key] : $default;
        $text = fn (string $key): ?string => isset($input[$key]) && trim((string) $input[$key]) !== '' ? trim((string) $input[$key]) : null;

        return match ($type) {
            HomeSectionType::HeroSlider => ['seconds_per_slide' => max(self::MIN_SECONDS, min(self::MAX_SECONDS, $int('seconds_per_slide', self::DEFAULT_SECONDS)))],
            HomeSectionType::CategoryGrid => ['columns' => max(2, min(8, $int('columns', 6))), CategorySelection::KEY => $ints('category_ids')],
            HomeSectionType::ProductCarousel => [
                'selection' => (string) $input['selection'],
                'limit' => max(1, min(24, $int('limit', 8))),
                'product_ids' => array_values(array_unique($ints('product_ids'))),
                CategorySelection::KEY => $ints('category_ids'),
            ],
            HomeSectionType::CtaStrip => [
                'text' => $text('text'), 'button_label' => $text('button_label'),
                'button_link' => $text('button_link'), 'background_image' => $text('background_image'),
            ],
            HomeSectionType::Testimonials => [
                'selection' => (string) $input['selection'],
                'limit' => max(1, min(12, $int('limit', 3))),
                'review_ids' => self::idList((string) ($input['review_ids'] ?? '')),
            ],
            HomeSectionType::RichText => ['body' => SafeHtml::clean($text('body'))],
            HomeSectionType::FaqList => [
                'intro_title' => $text('intro_title'), 'intro_text' => $text('intro_text'),
                'limit' => max(1, min(20, $int('limit', 5))),
            ],
        };
    }

    /**
     * Stored config back to form values, for the edit screen.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function toForm(HomeSectionType $type, array $config): array
    {
        $form = $config;

        if (in_array($type, [HomeSectionType::CategoryGrid, HomeSectionType::ProductCarousel], true)) {
            $form['category_ids'] = CategorySelection::fromConfig($config);
        }
        if ($type === HomeSectionType::Testimonials) {
            $form['review_ids'] = implode(', ', (array) ($config['review_ids'] ?? []));
        }

        return $form;
    }

    /**
     * @return array<int, int>
     */
    private static function idList(string $value): array
    {
        return array_values(array_filter(array_map('intval', preg_split('/[\s,]+/', $value) ?: [])));
    }
}
