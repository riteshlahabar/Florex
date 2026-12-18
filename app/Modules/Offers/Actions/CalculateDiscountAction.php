<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Money;
use Florex\Offers\Enums\CouponType;
use Florex\Offers\Models\Coupon;

/**
 * Integer maths throughout, rounding down: a percent discount is a whole
 * number of paise, and no discount can ever exceed the subtotal. There is no
 * maximum-discount cap (removed at the owner's request, 18-12-2026).
 */
class CalculateDiscountAction
{
    public function handle(Coupon $coupon, Money $subtotal): Money
    {
        $discount = match ($coupon->type) {
            CouponType::Percent => intdiv($subtotal->paise * $coupon->value, 100),
            CouponType::Fixed => $coupon->value,
        };

        return Money::fromPaise(min($discount, $subtotal->paise));
    }
}
