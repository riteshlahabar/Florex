<?php

declare(strict_types=1);

namespace App\Support\Admin\Reports;

use App\Support\Dates;
use Carbon\CarbonImmutable;

/**
 * What one row of a report over time covers.
 */
enum PeriodUnit: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function label(): string
    {
        return match ($this) {
            self::Day => 'Day',
            self::Week => 'Week (Monday to Sunday)',
            self::Month => 'Month',
            self::Year => 'Year',
        };
    }

    /**
     * SQL giving the row a date belongs to, as text that sorts by time: the day,
     * the Monday of its week, yyyy-mm or yyyy. Only the week differs between
     * MySQL and SQLite.
     *
     * @param  string  $column  a name or expression from code, never from a request
     */
    public function sql(string $column, string $driver): string
    {
        return match ($this) {
            self::Day => "date({$column})",
            self::Week => $driver === 'sqlite'
                ? "date({$column}, 'weekday 0', '-6 days')"
                : "date_sub(date({$column}), interval weekday({$column}) day)",
            self::Month => "substr(date({$column}), 1, 7)",
            self::Year => "substr(date({$column}), 1, 4)",
        };
    }

    /**
     * What sql() gave, as a person reads it.
     */
    public function name(string $key): string
    {
        return match ($this) {
            self::Day => (string) Dates::date($key),
            self::Week => Dates::date($key).' to '.Dates::date(CarbonImmutable::parse($key, Dates::TIMEZONE)->addDays(6)),
            self::Month => CarbonImmutable::parse($key.'-01', Dates::TIMEZONE)->format('F Y'),
            self::Year => $key,
        };
    }

    /**
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $unit) {
            $options[$unit->value] = $unit->label();
        }

        return $options;
    }
}
