<?php

declare(strict_types=1);

namespace App\Support\Address;

/**
 * The one way FLOREX writes an address, on every screen, email and export:
 * Address, Area / Locality, City / Village, Landmark, District, State, PIN code.
 *
 * Empty parts are skipped, so an address saved before a field existed reads
 * normally. The app follows the same rule in `core/types/address_format.dart`.
 */
final class AddressFormat
{
    /** Field => label, in the standard order. Forms and export headings use these. */
    public const LABELS = [
        'full_address' => 'Address',
        'area' => 'Area / Locality',
        'city' => 'City / Village',
        'landmark' => 'Landmark',
        'district' => 'District',
        'state' => 'State',
        'pincode' => 'PIN code',
    ];

    /**
     * The raw values in the standard order, for an export row.
     *
     * @return array<int, string|null>
     */
    public static function values(mixed $source): array
    {
        return array_map(
            fn (string $field): ?string => self::text(data_get($source, $field)),
            array_keys(self::LABELS),
        );
    }

    /**
     * Display lines: address; area and city; landmark; district, state and PIN.
     *
     * @param  mixed  $source  a saved address, an order, or an array of the same fields
     * @return array<int, string>
     */
    public static function lines(mixed $source): array
    {
        [$address, $area, $city, $landmark, $district, $state, $pincode] = self::values($source);

        // Named, because a city and its district often share a name.
        if ($district !== null && preg_match('/^dist/i', $district) !== 1) {
            $district = "Dist. {$district}";
        }

        $region = implode(', ', array_filter([$district, $state]));

        return array_values(array_filter([
            $address,
            implode(', ', array_filter([$area, $city])),
            $landmark,
            implode(' – ', array_filter([$region, $pincode])),
        ]));
    }

    public static function line(mixed $source): string
    {
        return implode(', ', self::lines($source));
    }

    private static function text(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }
}
