<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories;

use App\Support\Money;
use Florex\Offers\Models\CouponRedemption;

/**
 * Usage is counted from this table rather than from a counter column on the
 * coupon: a counter would drift every time an order is rejected.
 */
class CouponRedemptionRepository
{
    public function totalRedemptions(int $couponId): int
    {
        return CouponRedemption::query()
            ->where('coupon_id', $couponId)
            ->count();
    }

    public function redemptionsByUser(int $couponId, int $userId): int
    {
        return CouponRedemption::query()
            ->where('coupon_id', $couponId)
            ->where('user_id', $userId)
            ->count();
    }

    public function create(int $couponId, int $userId, int $orderId, Money $discount): CouponRedemption
    {
        return CouponRedemption::query()->create([
            'coupon_id' => $couponId,
            'user_id' => $userId,
            'order_id' => $orderId,
            'discount_paise' => $discount->paise,
        ]);
    }

    public function deleteForOrder(int $orderId): void
    {
        CouponRedemption::query()->where('order_id', $orderId)->delete();
    }
}
