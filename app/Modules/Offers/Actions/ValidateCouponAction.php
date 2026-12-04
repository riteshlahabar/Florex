<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Money;
use Florex\Offers\Data\CouponEvaluation;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\CouponRedemptionRepository;
use Florex\Offers\Repositories\CouponRepository;
use Illuminate\Support\Carbon;

/**
 * The single source of coupon truth. Called when the customer applies a coupon
 * to the cart, and again inside PlaceOrderAction - a coupon can expire or be
 * fully claimed between the cart and the pay button.
 */
class ValidateCouponAction
{
    public function __construct(
        private readonly CouponRepository $coupons,
        private readonly CouponRedemptionRepository $redemptions,
        private readonly CalculateDiscountAction $calculateDiscount,
    ) {}

    /**
     * @throws CouponInvalidException
     */
    public function handle(string $code, Money $subtotal, ?int $userId): CouponEvaluation
    {
        $coupon = $this->coupons->findActiveByCode($code);

        if ($coupon === null) {
            throw CouponInvalidException::unknown(mb_strtoupper(trim($code)));
        }

        $this->assertWithinDateWindow($coupon);
        $this->assertSubtotalQualifies($coupon, $subtotal);
        $this->assertWithinUsageLimits($coupon, $userId);

        return new CouponEvaluation($coupon, $this->calculateDiscount->handle($coupon, $subtotal));
    }

    /**
     * @throws CouponInvalidException
     */
    private function assertWithinDateWindow(Coupon $coupon): void
    {
        $now = Carbon::now();

        if ($coupon->starts_at !== null && $now->lessThan($coupon->starts_at)) {
            throw CouponInvalidException::notStarted();
        }

        if ($coupon->ends_at !== null && $now->greaterThan($coupon->ends_at)) {
            throw CouponInvalidException::expired();
        }
    }

    /**
     * @throws CouponInvalidException
     */
    private function assertSubtotalQualifies(Coupon $coupon, Money $subtotal): void
    {
        if ($coupon->min_order_paise !== null && $subtotal->paise < $coupon->min_order_paise->paise) {
            throw CouponInvalidException::minimumNotMet($coupon->min_order_paise);
        }
    }

    /**
     * @throws CouponInvalidException
     */
    private function assertWithinUsageLimits(Coupon $coupon, ?int $userId): void
    {
        if ($coupon->usage_limit !== null
            && $this->redemptions->totalRedemptions($coupon->id) >= $coupon->usage_limit) {
            throw CouponInvalidException::usageLimitReached();
        }

        if ($coupon->per_user_limit !== null && $userId !== null
            && $this->redemptions->redemptionsByUser($coupon->id, $userId) >= $coupon->per_user_limit) {
            throw CouponInvalidException::perUserLimitReached();
        }
    }
}
