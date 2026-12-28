<?php

declare(strict_types=1);

namespace Florex\Orders\Actions;

use App\Support\Money;
use App\Support\Pricing\ChargeRules;
use Florex\Cart\Models\Cart;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Exceptions\ApprovalRequiredException;
use Florex\Customers\Support\PriceAccess;
use Florex\Offers\Actions\ValidateCouponAction;
use Florex\Offers\Data\CouponEvaluation;
use Florex\Offers\Data\CouponLine;
use Florex\Orders\Data\OrderQuote;
use Florex\Orders\Data\PricedLine;
use Florex\Orders\Exceptions\MinimumOrderNotMetException;

/**
 * The one place an order's money is worked out - the checkout quote and order
 * placement both call it, so what the customer is shown is what is charged.
 *
 * - Subtotal: current selling prices (before tax) x quantity.
 * - Coupon discount, re-validated.
 * - Minimum order (`orders.minimum_order_paise`, 0 = none) on the subtotal.
 * - Delivery: the PIN's charge, or free once the order after discount reaches
 *   `delivery.free_delivery_threshold_paise` (0 = never free).
 * - Tax per line at the product's own rate (default 0), on the line's share of
 *   the discounted amount, rounded to the paisa. A coupon limited to some
 *   products lowers the tax of those lines only.
 */
class PriceOrderAction
{
    public const MINIMUM_ORDER_SETTING = 'orders.minimum_order_paise';

    public const FREE_DELIVERY_SETTING = 'delivery.free_delivery_threshold_paise';

    public function __construct(
        private readonly RepriceCartAction $repriceCart,
        private readonly ValidateCouponAction $validateCoupon,
        private readonly SettingsRepository $settings,
        private readonly PriceAccess $access,
    ) {}

    /**
     * @throws ApprovalRequiredException
     * @throws MinimumOrderNotMetException
     */
    public function handle(Cart $cart, Money $pinDeliveryCharge, ?string $couponCode, ?int $userId): OrderQuote
    {
        // Quote and placement both pass here, so neither trusts the route's check.
        $this->access->assertCanBuy($userId);

        $lines = $this->repriceCart->handle($cart);
        $subtotal = array_reduce($lines, fn (Money $carry, PricedLine $line): Money => $carry->plus($line->lineTotal()), Money::zero());

        $minimum = $this->settings->integer(self::MINIMUM_ORDER_SETTING, 0);

        if ($minimum > 0 && $subtotal->paise < $minimum) {
            throw MinimumOrderNotMetException::below(Money::fromPaise($minimum));
        }

        $couponCode ??= $cart->coupon?->code;
        $coupon = $couponCode !== null ? $this->validateCoupon->handle($couponCode, $subtotal, $userId, array_filter(
            array_map(fn (PricedLine $line): ?CouponLine => $line->couponLine, $lines),
        )) : null;
        $discount = $coupon?->discount ?? Money::zero();

        $threshold = $this->settings->integer(self::FREE_DELIVERY_SETTING, 0);
        $freeDelivery = ChargeRules::isFreeDelivery($subtotal, $discount, $threshold);
        $deliveryCharge = $freeDelivery ? Money::zero() : $pinDeliveryCharge;

        $lines = $this->taxLines($lines, $subtotal->paise, $coupon);
        $tax = Money::fromPaise(array_sum(array_map(fn (PricedLine $line): int => $line->taxPaise, $lines)));

        return new OrderQuote(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            deliveryCharge: $deliveryCharge,
            tax: $tax,
            total: $subtotal->minus($discount)->plus($deliveryCharge)->plus($tax),
            coupon: $coupon,
            freeDelivery: $freeDelivery,
            freeDeliveryThreshold: $threshold > 0 ? Money::fromPaise($threshold) : null,
        );
    }

    /**
     * Only a line the coupon covers shares its discount.
     *
     * @param  array<int, PricedLine>  $lines
     * @return array<int, PricedLine>
     */
    private function taxLines(array $lines, int $subtotalPaise, ?CouponEvaluation $coupon): array
    {
        foreach ($lines as $key => $line) {
            $lines[$key] = $line->withTax($coupon?->covers($key)
                ? ChargeRules::lineTax($line->lineTotal()->paise, $line->taxRateBp, $coupon->coveredSubtotal->paise, $coupon->discount->paise)
                : ChargeRules::lineTax($line->lineTotal()->paise, $line->taxRateBp, $subtotalPaise, 0));
        }

        return $lines;
    }
}
