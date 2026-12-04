<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

/**
 * "Which categories does this selection cover?" - read out of an admin-entered
 * JSON config.
 *
 * One shared reader because the codebase briefly had two conventions for the
 * same idea: home sections' `category_grid` and offers used `category_ids`
 * (plural, array) while `product_carousel` used `category_id` (singular,
 * scalar). The offers resolver copied the singular form, never matched the
 * plural key the seeder wrote, and silently resolved every offer to zero
 * products - a failure that looks like empty data rather than a bug.
 *
 * **`category_ids` is the canonical form.** The singular key is still accepted
 * so a config saved before this was settled keeps working rather than silently
 * emptying a section.
 */
final readonly class CategorySelection
{
    public const KEY = 'category_ids';

    public const LEGACY_KEY = 'category_id';

    /**
     * Category ids from a config payload, in the order given, duplicates and
     * non-numeric entries dropped.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, int>
     */
    public static function fromConfig(array $config): array
    {
        $value = $config[self::KEY] ?? $config[self::LEGACY_KEY] ?? [];

        $ids = array_map('intval', array_filter(
            (array) $value,
            fn (mixed $each): bool => is_numeric($each)
        ));

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function isPresentIn(array $config): bool
    {
        return self::fromConfig($config) !== [];
    }
}
