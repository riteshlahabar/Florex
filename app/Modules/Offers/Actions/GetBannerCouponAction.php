<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\CouponRedemptionRepository;
use Florex\Offers\Repositories\CouponRepository;

/**
 * The coupon the owner promotes on the Offers page, or null. A code that is
 * switched off, outside its dates or fully claimed is not shown: the customer
 * would only be refused at checkout.
 */
class GetBannerCouponAction
{
    public const string CODE_SETTING = 'offers.banner_coupon_code';

    public function __construct(
        private readonly CouponRepository $coupons,
        private readonly CouponRedemptionRepository $redemptions,
    ) {}

    public function handle(): ?Coupon
    {
        $code = trim((string) setting(self::CODE_SETTING));
        $coupon = $code === '' ? null : $this->coupons->findActiveByCode($code);

        if ($coupon === null || $coupon->starts_at?->isFuture() || $coupon->ends_at?->isPast()) {
            return null;
        }

        $isClaimed = $coupon->usage_limit !== null
            && $this->redemptions->totalRedemptions($coupon->id) >= $coupon->usage_limit;

        return $isClaimed ? null : $coupon;
    }
}
