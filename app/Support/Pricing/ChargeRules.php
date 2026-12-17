<?php

declare(strict_types=1);

namespace App\Support\Pricing;

use App\Support\Money;

/**
 * The arithmetic behind free delivery and tax, shared by the cart/checkout
 * summary (CalculateCartTotalsAction) and the authoritative order pricing
 * (PriceOrderAction), so the total a customer is shown is the total charged.
 *
 * Pure functions: settings are read by the callers.
 */
final class ChargeRules
{
    /**
     * Delivery is free once the order after discount reaches the threshold.
     * A threshold of 0 means delivery is never free.
     */
    public static function isFreeDelivery(Money $subtotal, Money $discount, int $thresholdPaise): bool
    {
        return $thresholdPaise > 0 && $subtotal->minus($discount)->paise >= $thresholdPaise;
    }

    /**
     * Tax on one line at its rate (basis points), charged on the line's share
     * of the discounted amount and rounded to the nearest paisa.
     */
    public static function lineTax(int $lineTotalPaise, int $taxRateBp, int $subtotalPaise, int $discountPaise): int
    {
        if ($taxRateBp <= 0 || $subtotalPaise <= 0) {
            return 0;
        }

        $taxable = max(0, $lineTotalPaise - intdiv($discountPaise * $lineTotalPaise, $subtotalPaise));

        return intdiv($taxable * $taxRateBp + 5000, 10000);
    }
}
