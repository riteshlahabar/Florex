<?php

declare(strict_types=1);

namespace Florex\Cart\Support;

use App\Support\Analytics\AnalyticsEvent;
use App\Support\Money;
use Florex\Cart\Data\CartTotals;
use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;

/**
 * What Google Analytics is told about a cart. Called only behind
 * `customer.approved`, so whoever gets it may see prices.
 */
final class CartAnalytics
{
    public static function addToCart(CartItem $line, int $quantity): AnalyticsEvent
    {
        return new AnalyticsEvent('add_to_cart', [
            'currency' => 'INR',
            'value' => AnalyticsEvent::amount(self::price($line)->times($quantity)),
            'items' => [self::item($line, $quantity)],
        ]);
    }

    /**
     * Once for the same lines: applying a coupon or a refused order loads the
     * page again.
     */
    public static function beginCheckout(Cart $cart, CartTotals $totals): AnalyticsEvent
    {
        $lines = $cart->items->map(fn (CartItem $line): string => $line->product_variant_id.'x'.$line->quantity)->implode(',');

        return new AnalyticsEvent('begin_checkout', array_filter([
            'currency' => 'INR',
            'value' => AnalyticsEvent::amount($totals->subtotal),
            'coupon' => $cart->coupon?->code,
            'items' => $cart->items->map(fn (CartItem $line): array => self::item($line, $line->quantity))->values()->all(),
        ]), once: 'checkout:'.$cart->id.':'.$lines);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(CartItem $line, int $quantity): array
    {
        return array_filter([
            'item_id' => $line->variant?->sku,
            'item_name' => $line->variant?->product?->name,
            'item_variant' => $line->variant?->name,
            'price' => AnalyticsEvent::amount(self::price($line)),
            'quantity' => $quantity,
        ]);
    }

    /**
     * The price now, which is what the cart shows and charges.
     */
    private static function price(CartItem $line): Money
    {
        return $line->variant?->price_paise ?? $line->unit_price_paise;
    }

    private function __construct() {}
}
