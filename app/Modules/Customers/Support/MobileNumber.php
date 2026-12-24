<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

/**
 * One spelling of an Indian mobile number: its 10 digits.
 *
 * The number is the customer's identity, so `+91 98765 43210`, `098765 43210`
 * and `9876543210` have to resolve to the same account - otherwise a prefix
 * silently creates a second customer with an empty order history.
 *
 * Normalising happens at the edge of every flow that takes a number: sending a
 * code, verifying it, and finding or creating the customer behind it.
 */
final class MobileNumber
{
    /** A normalised number, for validation rules. */
    public const string PATTERN = '/^[6-9]\d{9}$/';

    public static function normalise(string $phone): string
    {
        $digits = (string) preg_replace('/\D+/', '', $phone);

        return match (true) {
            strlen($digits) === 12 && str_starts_with($digits, '91') => substr($digits, 2),
            strlen($digits) === 11 && str_starts_with($digits, '0') => substr($digits, 1),
            default => $digits,
        };
    }

    private function __construct() {}
}
