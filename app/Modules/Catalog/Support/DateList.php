<?php

declare(strict_types=1);

namespace Florex\Catalog\Support;

use App\Support\Dates;
use Closure;
use InvalidArgumentException;

/**
 * A product's list of delivery dates: typed as dd-mm-yyyy separated by commas
 * or new lines, on the form and in the sheet, and stored as yyyy-mm-dd.
 */
final class DateList
{
    public const int MAX = 100;

    /**
     * @return array<int, string> yyyy-mm-dd, in date order, each once
     *
     * @throws InvalidArgumentException naming the first one that is not a date
     */
    public static function parse(?string $typed): array
    {
        $parts = preg_split('/[\s,;]+/', trim((string) $typed), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $dates = array_unique(array_map(fn (string $part): string => Dates::parseDate($part)->format('Y-m-d'), $parts));
        sort($dates);

        return $dates;
    }

    /**
     * @param  array<int, string>|null  $dates  yyyy-mm-dd
     */
    public static function format(?array $dates): string
    {
        return implode(', ', array_map(fn (string $date): string => (string) Dates::date($date), $dates ?? []));
    }

    /** The validation rule for the field. */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            try {
                $dates = self::parse((string) $value);
            } catch (InvalidArgumentException) {
                $fail('Write each date as dd-mm-yyyy, separated by commas, e.g. 14-02-2027, 15-02-2027.');

                return;
            }

            if (count($dates) > self::MAX) {
                $fail('List up to '.self::MAX.' dates.');
            }
        };
    }

    private function __construct() {}
}
