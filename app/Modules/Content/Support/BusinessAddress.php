<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * FLOREX's own address from the contact settings, in the shape AddressFormat
 * reads. A part the owner has not filled in stays blank and is not shown.
 */
final class BusinessAddress
{
    /** Address field => setting key, in the standard address order. */
    public const SETTINGS = [
        'full_address' => 'contact.address',
        'area' => 'contact.area',
        'city' => 'contact.city',
        'landmark' => 'contact.landmark',
        'district' => 'contact.district',
        'state' => 'contact.state',
        'pincode' => 'contact.pincode',
    ];

    /**
     * @return array<string, string|null>
     */
    public static function parts(): array
    {
        return array_map(fn (string $key): ?string => setting($key), self::SETTINGS);
    }
}
