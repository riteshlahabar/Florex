<?php

declare(strict_types=1);

namespace App\Support\Admin\Export;

/**
 * Neutralises spreadsheet formulas in exported cells (CSV/formula injection).
 *
 * Exports carry text customers typed - names, addresses, review and contact
 * messages. A value such as `=HYPERLINK(...)` would run as a formula when
 * staff open the file in Excel. Any text starting with = + - @ or a tab/CR is
 * prefixed with an apostrophe, which spreadsheets treat as "this is text".
 * Plain numbers, negatives included, are left alone.
 */
final class SafeCell
{
    public static function value(string|int|float|null $value): string|int|float|null
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /**
     * @param  array<int, string|int|float|null>  $row
     * @return array<int, string|int|float|null>
     */
    public static function row(array $row): array
    {
        return array_map(self::value(...), $row);
    }
}
