<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Florex\Cart\Models\Cart;
use Florex\Delivery\Actions\ValidateDeliveryScheduleAction;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Orders\Data\OrderQuote;
use Florex\Orders\Data\PricedLine;

/**
 * A dry run before payment: re-prices the cart, applies the coupon, adds the
 * delivery charge for the PIN and validates the schedule - writing nothing.
 *
 * Checkout calls this on every change, so a customer never reaches the pay
 * button with an order that placement would refuse.
 */
class QuoteOrderAction
{
    public function __construct(
        private readonly RepriceCartAction $repriceCart,
        private readonly ValidateDeliveryScheduleAction $validateSchedule,
        private readonly ValidateCouponAction $validateCoupon,
    ) {}

    public function handle(
        Cart $cart,
        string $pincode,
        CarbonImmutable $deliveryDate,
        int $deliverySlotId,
        ?string $couponCode = null,
    ): OrderQuote {
        $schedule = $this->validateSchedule->handle($pincode, $deliveryDate, $deliverySlotId);
        $lines = $this->repriceCart->handle($cart);

        $subtotal = array_reduce(
            $lines,
            fn (Money $carry, PricedLine $line): Money => $carry->plus($line->lineTotal()),
            Money::zero(),
        );

        $couponCode ??= $cart->coupon?->code;
        $coupon = $couponCode !== null
            ? $this->validateCoupon->handle($couponCode, $subtotal, $cart->user_id)
            : null;

        $discount = $coupon?->discount ?? Money::zero();
        $deliveryCharge = $schedule->serviceability->deliveryCharge;

        // Tax stays zero until the client confirms whether GST applies to fresh
        // flowers; the column and this field exist so adding a rule is one change.
        $tax = Money::zero();

        return new OrderQuote(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            deliveryCharge: $deliveryCharge,
            tax: $tax,
            total: $subtotal->minus($discount)->plus($deliveryCharge)->plus($tax),
            coupon: $coupon,
        );
    }
}
