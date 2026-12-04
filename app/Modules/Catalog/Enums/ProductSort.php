<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * The shop's sort options - exactly the set the FLOREX prototype's select
 * offers, no more. Price sorting is by the product's lowest sellable variant
 * price, which the repository resolves in SQL so it survives pagination.
 */
enum ProductSort: string
{
    case Featured = 'featured';
    case Newest = 'newest';
    case NameAsc = 'name-asc';
    case NameDesc = 'name-desc';
    case PriceLow = 'price-low';
    case PriceHigh = 'price-high';

    /**
     * A hand-edited query string must not produce a 500, so anything
     * unrecognised falls back to the default rather than throwing.
     */
    public static function fromRequest(?string $value): self
    {
        return self::tryFrom((string) $value) ?? self::Featured;
    }

    public function sortsByPrice(): bool
    {
        return $this === self::PriceLow || $this === self::PriceHigh;
    }

    /**
     * @return array<int, array{column: string, direction: string}>
     */
    public function orderBy(): array
    {
        return match ($this) {
            self::Featured => [
                ['column' => 'products.is_featured', 'direction' => 'desc'],
                ['column' => 'products.sort_order', 'direction' => 'asc'],
                ['column' => 'products.id', 'direction' => 'asc'],
            ],
            self::Newest => [
                ['column' => 'products.created_at', 'direction' => 'desc'],
                ['column' => 'products.id', 'direction' => 'desc'],
            ],
            self::NameAsc => [['column' => 'products.name', 'direction' => 'asc']],
            self::NameDesc => [['column' => 'products.name', 'direction' => 'desc']],
            self::PriceLow => [['column' => 'min_price_paise', 'direction' => 'asc']],
            self::PriceHigh => [['column' => 'min_price_paise', 'direction' => 'desc']],
        };
    }
}
