<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use Florex\Cart\Models\Cart;
use Florex\Cart\Repositories\CartRepository;
use Florex\Cart\Support\CouponLines;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Florex\Customers\Support\PriceAccess;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Data\CouponEvaluation;
use Florex\Offers\Exceptions\CouponInvalidException;

/**
 * Validity is decided by Offers, never here. The coupon is then stored on the
 * cart and re-validated at placement, because it can expire in between.
 */
class ApplyCouponAction
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly ValidateCouponAction $validateCoupon,
        private readonly CalculateCartTotalsAction $calculateTotals,
        private readonly PriceAccess $access,
    ) {}

    /**
     * @throws ApprovalRequiredException
     * @throws CouponInvalidException
     */
    public function handle(Cart $cart, string $code): CouponEvaluation
    {
        $this->access->assertCanBuy($cart->user_id);

        $subtotal = $this->calculateTotals->handle($cart)->subtotal;

        $evaluation = $this->validateCoupon->handle($code, $subtotal, $cart->user_id, CouponLines::of($cart));

        $this->carts->setCoupon($cart, $evaluation->coupon->id);

        return $evaluation;
    }
}
