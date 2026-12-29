<?php

declare(strict_types=1);

namespace Florex\Offers\Enums;

use Florex\Catalog\Data\CategorySelection;

/**
 * Which products a coupon takes money off.
 */
enum CouponScope: string
{
    case All = 'all';
    case Category = 'category';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All products',
            self::Category => 'Products from categories',
            self::Manual => 'Chosen products',
        };
    }

    /**
     * What is stored beside it, in the keys CouponCoverage reads.
     *
     * @param  array<int, int|string>  $productIds
     * @param  array<int, int|string>  $categoryIds
     * @return array<string, array<int, int>>|null
     */
    public function config(array $productIds, array $categoryIds): ?array
    {
        $ids = fn (array $list): array => array_values(array_unique(array_map('intval', $list)));

        return match ($this) {
            self::All => null,
            self::Manual => ['product_ids' => $ids($productIds)],
            self::Category => [CategorySelection::KEY => $ids($categoryIds)],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            array_column(self::cases(), 'value'),
            array_map(fn (self $scope): string => $scope->label(), self::cases()),
        );
    }
}
