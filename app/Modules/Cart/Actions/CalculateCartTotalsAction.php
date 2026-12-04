<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use App\Support\Money;
use Florex\Cart\Data\CartTotals;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Exceptions\CouponInvalidException;

/**
 * A preview for the cart and checkout screens, all in paise. The delivery charge
 * is zero until a PIN is known, and an invalid coupon simply contributes no
 * discount here - Orders is where a bad coupon blocks the order.
 */
class CalculateCartTotalsAction
{
    public function __construct(
        private readonly ValidateCouponAction $validateCoupon,
        private readonly CheckServiceabilityAction $checkServiceability,
    ) {}

    public function handle(Cart $cart, ?string $pincode = null): CartTotals
    {
        $cart->loadMissing(['items.variant', 'coupon']);

        $subtotal = Money::zero();
        $itemCount = 0;

        foreach ($cart->items as $item) {
            $subtotal = $subtotal->plus($this->lineTotal($item));
            $itemCount += $item->quantity;
        }

        $discount = $this->discount($cart, $subtotal);
        $deliveryCharge = $this->deliveryCharge($pincode);

        return new CartTotals(
            subtotal: $subtotal,
            discount: $discount,
            deliveryCharge: $deliveryCharge,
            tax: Money::zero(),
            total: $subtotal->minus($discount)->plus($deliveryCharge),
            itemCount: $itemCount,
        );
    }

    /**
     * The live variant price where the variant is still loadable, so the
     * storefront can show that a snapshotted price has moved.
     */
    private function lineTotal(CartItem $item): Money
    {
        return ($item->variant?->price_paise ?? $item->unit_price_paise)->times($item->quantity);
    }

    private function discount(Cart $cart, Money $subtotal): Money
    {
        if ($cart->coupon === null) {
            return Money::zero();
        }

        try {
            return $this->validateCoupon
                ->handle($cart->coupon->code, $subtotal, $cart->user_id)
                ->discount;
        } catch (CouponInvalidException) {
            return Money::zero();
        }
    }

    private function deliveryCharge(?string $pincode): Money
    {
        if ($pincode === null) {
            return Money::zero();
        }

        return $this->checkServiceability->handle($pincode)->deliveryCharge;
    }
}
