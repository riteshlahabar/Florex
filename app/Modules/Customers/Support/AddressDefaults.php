<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

/**
 * FLOREX delivers only in Nashik, so city and state default to it wherever an
 * address is taken (website, app, admin). The PIN is still checked against the
 * serviceable list - these two fields decide nothing on their own.
 */
final class AddressDefaults
{
    public const CITY = 'Nashik';

    public const STATE = 'Maharashtra';
}
