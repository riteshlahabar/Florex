<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Money;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Models\Coupon;

/**
 * Integer maths throughout, rounding down: a percent discount can never exceed
 * its cap by a paisa, and a fixed discount can never exceed the subtotal.
 */
class CalculateDiscountAction
{
    public function handle(Coupon $coupon, Money $subtotal): Money
    {
        $discount = match ($coupon->type) {
            CouponType::Percent => intdiv($subtotal->paise * $coupon->value, 100),
            CouponType::Fixed => $coupon->value,
        };

        $cap = $coupon->max_discount_paise;

        if ($coupon->type === CouponType::Percent && $cap !== null) {
            $discount = min($discount, $cap->paise);
        }

        return Money::fromPaise(min($discount, $subtotal->paise));
    }
}
