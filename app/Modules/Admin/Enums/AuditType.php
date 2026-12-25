<?php

declare(strict_types=1);

namespace Florex\Admin\Enums;

/**
 * What kind of thing a change-log entry is about.
 */
enum AuditType: string
{
    case Price = 'price';
    case Stock = 'stock';
    case Setting = 'setting';
    case AdminUser = 'admin_user';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::Price => 'Price',
            self::Stock => 'Stock',
            self::Setting => 'Settings',
            self::AdminUser => 'Admin users',
            self::Customer => 'Customers',
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        return array_column(array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        ), 'label', 'value');
    }
}
