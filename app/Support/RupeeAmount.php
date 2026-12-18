<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Rupees typed into an admin form, such as 49 or 49.50, read as exact paise.
 */
final class RupeeAmount
{
    /** Up to six digits, as the delivery sheets allow. */
    public const string RULE = 'regex:/^\d{1,6}(\.\d{1,2})?$/';

    /**
     * Null when the box was left empty, which is not the same as 0.
     */
    public static function paise(mixed $typed): ?int
    {
        return $typed === null || $typed === '' ? null : Money::fromRupees((string) $typed)->paise;
    }
}
