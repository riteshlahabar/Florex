<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use Carbon\CarbonImmutable;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Actions\GetDeliveryLimitsAction;
use Florex\Delivery\Actions\ValidateDeliveryScheduleAction;
use Florex\Orders\Data\OrderQuote;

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
        private readonly ValidateDeliveryScheduleAction $validateSchedule,
        private readonly GetDeliveryLimitsAction $deliveryLimits,
        private readonly PriceOrderAction $price,
    ) {}

    public function handle(
        Cart $cart,
        string $pincode,
        CarbonImmutable $deliveryDate,
        int $deliverySlotId,
        ?string $couponCode = null,
    ): OrderQuote {
        $schedule = $this->validateSchedule->handle(
            $pincode,
            $deliveryDate,
            $deliverySlotId,
            $this->deliveryLimits->forVariants($cart->items->pluck('product_variant_id')->all()),
        );

        return $this->price->handle($cart, $schedule->serviceability->deliveryCharge, $couponCode, $cart->user_id);
    }
}
