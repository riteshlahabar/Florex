<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

/**
 * One spelling of an email address.
 *
 * The address is the customer's identity, so `Asha@Gmail.com` and
 * `asha@gmail.com ` have to resolve to the same account - otherwise a
 * capital letter silently creates a second customer with an empty order
 * history, and the unique index does not stop it.
 *
 * Normalising happens at the edge of every flow that takes an address: sending
 * a code, verifying it, and finding or creating the customer behind it.
 */
final class EmailAddress
{
    public static function normalise(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    private function __construct() {}
}
