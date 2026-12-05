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
    /** @var array<int, string> */
    public const BADGE_ICONS = ['flower', 'clock', 'pin', 'lock'];

    /**
     * field => [label, kind, help]
     *
     * @return array<string, array{0: string, 1: string, 2?: string}>
     */
    public static function for(HomeSectionType $type): array
    {
        return match ($type) {
            HomeSectionType::HeroSlider => [
                'banner_ids' => ['Banners', 'banners', 'None chosen shows every live banner, in banner order.'],
                'autoplay_seconds' => ['Seconds per slide', 'int', '0 turns autoplay off.'],
            ],
            HomeSectionType::CategoryGrid => [
                'columns' => ['Tiles per row', 'int'],
                'category_ids' => ['Categories', 'categories', 'None chosen shows every menu category.'],
            ],
            HomeSectionType::ProductCarousel => [
                'selection' => ['Products', 'carousel'],
                'limit' => ['How many', 'int'],
                'product_skus' => ['Product SKUs', 'text', 'Hand-picked only, comma separated.'],
                'category_ids' => ['Categories', 'categories', 'Category selection only.'],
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
            HomeSectionType::UspBadges => [
                'badges' => ['Badges', 'badges', 'One per line: icon | label | text. Icons: '.implode(', ', self::BADGE_ICONS).'.'],
            ],
            HomeSectionType::RichText => [
                'body' => ['Body', 'html', 'Simple HTML. Scripts and styles are removed on save.'],
            ],
            HomeSectionType::FaqList => [
                'intro_title' => ['Side card heading', 'text'],
                'intro_text' => ['Side card text', 'textarea'],
                'limit' => ['How many questions', 'int', 'Taken from the active FAQs, in FAQ order.'],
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
                'banners', 'categories' => ['nullable', 'array'],
                'carousel' => ['required', 'in:featured,newest,offer,manual,category'],
                'testimonials' => ['required', 'in:auto_by_rating,manual'],
                'link' => ['nullable', 'string', 'max:255', new SafeLink],
                'image' => ['nullable', new PublicImagePath],
                'textarea', 'badges' => ['nullable', 'string', 'max:2000'],
                'html' => ['nullable', 'string', 'max:50000'],
                default => ['nullable', 'string', 'max:1000'],
            };

            if (in_array($kind, ['banners', 'categories'], true)) {
                $rules["config.{$field}.*"] = ['integer', $kind === 'banners' ? 'exists:banners,id' : 'exists:categories,id'];
            }
        }

        return $rules;
    }

    /**
     * Submitted fields to stored config. `$productIds` are the SKUs already
     * resolved by the request.
     *
     * @param  array<string, mixed>  $input
     * @param  array<int, int>  $productIds
     * @return array<string, mixed>
     */
    public static function toConfig(HomeSectionType $type, array $input, array $productIds = []): array
    {
        $ints = fn (string $key): array => array_values(array_map('intval', (array) ($input[$key] ?? [])));
        $int = fn (string $key, int $default): int => isset($input[$key]) && $input[$key] !== '' ? (int) $input[$key] : $default;
        $text = fn (string $key): ?string => isset($input[$key]) && trim((string) $input[$key]) !== '' ? trim((string) $input[$key]) : null;

        return match ($type) {
            HomeSectionType::HeroSlider => ['banner_ids' => $ints('banner_ids'), 'autoplay_seconds' => $int('autoplay_seconds', 6)],
            HomeSectionType::CategoryGrid => ['columns' => max(2, min(8, $int('columns', 6))), CategorySelection::KEY => $ints('category_ids')],
            HomeSectionType::ProductCarousel => [
                'selection' => (string) $input['selection'],
                'limit' => max(1, min(24, $int('limit', 8))),
                'product_ids' => $productIds,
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
            HomeSectionType::UspBadges => ['badges' => self::parseBadges((string) ($input['badges'] ?? ''))],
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
     * @param  array<int, string>  $skus
     * @return array<string, mixed>
     */
    public static function toForm(HomeSectionType $type, array $config, array $skus = []): array
    {
        $form = $config;

        if ($type === HomeSectionType::ProductCarousel) {
            $form['product_skus'] = implode(', ', $skus);
        }
        if (in_array($type, [HomeSectionType::CategoryGrid, HomeSectionType::ProductCarousel], true)) {
            $form['category_ids'] = CategorySelection::fromConfig($config);
        }
        if ($type === HomeSectionType::Testimonials) {
            $form['review_ids'] = implode(', ', (array) ($config['review_ids'] ?? []));
        }
        if ($type === HomeSectionType::UspBadges) {
            $form['badges'] = implode("\n", array_map(
                fn (array $badge): string => implode(' | ', [$badge['icon'] ?? 'flower', $badge['label'] ?? '', $badge['text'] ?? '']),
                (array) ($config['badges'] ?? []),
            ));
        }

        return $form;
    }

    /**
     * "pin | Nashik delivery | Selected PIN codes" per line. An unknown icon
     * becomes the flower, which is also what the partial falls back to.
     *
     * @return array<int, array{icon: string, label: string, text: string}>
     */
    public static function parseBadges(string $lines): array
    {
        $badges = [];

        foreach (preg_split('/\R/', $lines) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line));

            if (($parts[1] ?? '') === '' && ($parts[0] ?? '') === '') {
                continue;
            }

            $badges[] = [
                'icon' => in_array($parts[0], self::BADGE_ICONS, true) ? $parts[0] : 'flower',
                'label' => $parts[1] ?? $parts[0],
                'text' => $parts[2] ?? '',
            ];
        }

        return $badges;
    }

    /**
     * @return array<int, int>
     */
    private static function idList(string $value): array
    {
        return array_values(array_filter(array_map('intval', preg_split('/[\s,]+/', $value) ?: [])));
    }
}
