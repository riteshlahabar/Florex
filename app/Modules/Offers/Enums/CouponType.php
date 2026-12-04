<?php

declare(strict_types=1);

namespace Florex\Offers\Enums;

/**
 * A coupon value is percent points when the type is Percent and paise when it is
 * Fixed - an integer either way.
 */
enum CouponType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
