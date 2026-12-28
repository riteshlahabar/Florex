<?php

declare(strict_types=1);

namespace Florex\Catalog\Enums;

/**
 * How well stocked a variant or product is, by what is free to sell. Decided by
 * Support\StockLevels. The value is what the API sends as `stock_status`.
 */
enum StockLevel: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::LowStock => 'Low stock',
            self::OutOfStock => 'Out of stock',
        };
    }

    /** Cuba badge colour. */
    public function badge(): string
    {
        return match ($this) {
            self::InStock => 'badge-light-success',
            self::LowStock => 'badge-light-warning',
            self::OutOfStock => 'badge-light-danger',
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $level) {
            $options[$level->value] = $level->label();
        }

        return $options;
    }
}
