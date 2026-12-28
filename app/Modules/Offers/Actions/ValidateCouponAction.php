<?php

declare(strict_types=1);

namespace Florex\Offers\Actions;

use App\Support\Money;
use Florex\Customers\Repositories\UserRepository;
use Florex\Offers\Data\CouponEvaluation;
use Florex\Offers\Data\CouponLine;
use Florex\Offers\Exceptions\CouponInvalidException;
use Florex\Offers\Models\Coupon;
use Florex\Offers\Repositories\CouponRedemptionRepository;
use Florex\Offers\Repositories\CouponRepository;
use Florex\Offers\Support\CouponCoverage;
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
        private readonly UserRepository $customers,
    ) {}

    /**
     * @param  array<int|string, CouponLine>  $lines  the cart's lines. A coupon limited to some products
     *                                                covers nothing without them, so leaving them out never gives more away.
     *
     * @throws CouponInvalidException
     */
    public function handle(string $code, Money $subtotal, ?int $userId, array $lines = []): CouponEvaluation
    {
        $coupon = $this->coupons->findActiveByCode($code);

        if ($coupon === null) {
            throw CouponInvalidException::unknown(mb_strtoupper(trim($code)));
        }

        $this->assertWithinDateWindow($coupon);
        $this->assertForCustomer($coupon, $userId);

        $covered = CouponCoverage::isEverything($coupon) ? null : CouponCoverage::covered($coupon, $lines);

        if ($covered === []) {
            throw CouponInvalidException::nothingCovered();
        }

        // The discount and the minimum both look only at what it covers.
        $base = $covered === null ? $subtotal : Money::fromPaise(array_sum(array_map(
            fn (CouponLine $line): int => $line->total->paise,
            $covered,
        )));

        $this->assertSubtotalQualifies($coupon, $base, $covered === null);
        $this->assertWithinUsageLimits($coupon, $userId);

        return new CouponEvaluation(
            $coupon,
            $this->calculateDiscount->handle($coupon, $base),
            $base,
            $covered === null ? null : array_keys($covered),
        );
    }

    /**
     * @throws CouponInvalidException
     */
    private function assertForCustomer(Coupon $coupon, ?int $userId): void
    {
        if ($coupon->customer_type !== null
            && ($userId === null || $this->customers->typeOf($userId) !== $coupon->customer_type)) {
            throw CouponInvalidException::notForThisCustomer();
        }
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
    private function assertSubtotalQualifies(Coupon $coupon, Money $subtotal, bool $isWholeCart): void
    {
        if ($coupon->min_order_paise !== null && $subtotal->paise < $coupon->min_order_paise->paise) {
            throw $isWholeCart
                ? CouponInvalidException::minimumNotMet($coupon->min_order_paise)
                : CouponInvalidException::coveredMinimumNotMet($coupon->min_order_paise);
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
