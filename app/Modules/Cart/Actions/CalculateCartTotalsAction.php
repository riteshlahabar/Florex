<?php

declare(strict_types=1);

namespace Florex\Cart\Actions;

use App\Support\Money;
use App\Support\Pricing\ChargeRules;
use Florex\Cart\Data\CartTotals;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Cart\Support\CouponLines;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Actions\CheckServiceabilityAction;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Data\CouponEvaluation;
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
        private readonly SettingsRepository $settings,
    ) {}

    public function handle(Cart $cart, ?string $pincode = null): CartTotals
    {
        $cart->loadMissing(['items.variant.product', 'coupon']);

        $subtotal = Money::zero();
        $itemCount = 0;

        foreach ($cart->items as $item) {
            $subtotal = $subtotal->plus($this->lineTotal($item));
            $itemCount += $item->quantity;
        }

        $coupon = $this->coupon($cart, $subtotal);
        $discount = $coupon?->discount ?? Money::zero();
        // Same free-delivery and tax rules as order placement (ChargeRules).
        $threshold = $this->settings->integer('delivery.free_delivery_threshold_paise', 0);
        $deliveryCharge = ChargeRules::isFreeDelivery($subtotal, $discount, $threshold)
            ? Money::zero()
            : $this->deliveryCharge($pincode);
        $tax = Money::fromPaise(array_sum($cart->items->map(fn (CartItem $item): int => ChargeRules::lineTax(
            $this->lineTotal($item)->paise,
            (int) ($item->variant?->product?->tax_rate_bp ?? 0),
            // Only a line the coupon covers shares its discount.
            $coupon?->covers($item->id) ? $coupon->coveredSubtotal->paise : $subtotal->paise,
            $coupon?->covers($item->id) ? $discount->paise : 0,
        ))->all()));

        return new CartTotals(
            subtotal: $subtotal,
            discount: $discount,
            deliveryCharge: $deliveryCharge,
            tax: $tax,
            total: $subtotal->minus($discount)->plus($deliveryCharge)->plus($tax),
            itemCount: $itemCount,
            freeDeliveryThreshold: $threshold > 0 ? Money::fromPaise($threshold) : null,
            minimumOrder: ($minimum = $this->settings->integer('orders.minimum_order_paise', 0)) > 0 ? Money::fromPaise($minimum) : null,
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

    private function coupon(Cart $cart, Money $subtotal): ?CouponEvaluation
    {
        if ($cart->coupon === null) {
            return null;
        }

        try {
            return $this->validateCoupon->handle($cart->coupon->code, $subtotal, $cart->user_id, CouponLines::of($cart));
        } catch (CouponInvalidException) {
            return null;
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
