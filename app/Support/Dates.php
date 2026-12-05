<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * IST calendar and the project's display formats.
 *
 * Delivery dates are IST calendar dates. Reading "today" from a UTC clock shifts
 * the date between 00:00 and 05:30 IST, which silently breaks the minimum lead
 * time, so date maths goes through this class.
 */
final class Dates
{
    public const TIMEZONE = 'Asia/Kolkata';

    public const DATE = 'd-m-Y';

    public const DATE_TIME = 'd-m-Y H:i';

    /**
     * dd-mm-yyyy, e.g. '04-12-2026'.
     */
    public static function date(DateTimeInterface|string|null $value): ?string
    {
        return self::ist($value)?->format(self::DATE);
    }

    /**
     * dd-mm-yyyy HH:mm, e.g. '04-12-2026 14:30'.
     */
    public static function dateTime(DateTimeInterface|string|null $value): ?string
    {
        return self::ist($value)?->format(self::DATE_TIME);
    }

    /**
     * The same moment, expressed in IST.
     */
    public static function ist(DateTimeInterface|string|null $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return CarbonImmutable::parse($value)->setTimezone(self::TIMEZONE);
    }

    /**
     * Start of the current day on the IST calendar.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * Parse a dd-mm-yyyy string submitted by a form or API client.
     */
    public static function parseDate(string $value): CarbonImmutable
    {
        $date = CarbonImmutable::createFromFormat('!'.self::DATE, $value, self::TIMEZONE);

        if ($date === null || $date->format(self::DATE) !== $value) {
            throw new InvalidArgumentException("Date [{$value}] is not in dd-mm-yyyy format.");
        }

        return $date;
    }

    /**
     * Parse a dd-mm-yyyy HH:mm string from an admin form or import, as IST.
     */
    public static function parseDateTime(string $value): CarbonImmutable
    {
        $moment = CarbonImmutable::createFromFormat('!'.self::DATE_TIME, $value, self::TIMEZONE);

        if ($moment === null || $moment->format(self::DATE_TIME) !== $value) {
            throw new InvalidArgumentException("Date-time [{$value}] is not in dd-mm-yyyy HH:mm format.");
        }

        return $moment;
    }
}
