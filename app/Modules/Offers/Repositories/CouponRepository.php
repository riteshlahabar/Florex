<?php

declare(strict_types=1);

namespace Florex\Offers\Repositories;

use Florex\Offers\Models\Coupon;
use Illuminate\Database\Eloquent\Builder;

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

    /**
     * Holds the row of a coupon that has a usage limit until the transaction
     * ends. A coupon without one needs no waiting.
     */
    public function lockLimited(string $code): void
    {
        Coupon::query()
            ->where('code', mb_strtoupper(trim($code)))
            ->where(fn (Builder $query) => $query->whereNotNull('usage_limit')->orWhereNotNull('per_user_limit'))
            ->lockForUpdate()
            ->first();
    }
}
