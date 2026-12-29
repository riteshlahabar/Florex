<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories;

use Florex\Offers\Models\Coupon;

class CouponRepository
{
    public function findActiveByCode(string $code): ?Coupon
    {
        return Coupon::query()
            ->where('code', mb_strtoupper(trim($code)))
            ->where('is_active', true)
            ->where('is_draft', false)
            ->first();
    }

    public function findActiveById(int $couponId): ?Coupon
    {
        return Coupon::query()
            ->whereKey($couponId)
            ->where('is_active', true)
            ->where('is_draft', false)
            ->first();
    }
}
