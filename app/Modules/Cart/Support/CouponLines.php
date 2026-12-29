<?php

declare(strict_types=1);

namespace Florex\Cart\Support;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Offers\Data\CouponLine;

/**
 * A cart's lines as a coupon sees them, keyed by cart item id.
 */
final class CouponLines
{
    /**
     * @return array<int, CouponLine>
     */
    public static function of(Cart $cart): array
    {
        return $cart->loadMissing('items.variant.product')->items
            ->filter(fn (CartItem $item): bool => $item->variant !== null)
            ->mapWithKeys(fn (CartItem $item): array => [$item->id => CouponLine::of($item->variant, $item->quantity)])
            ->all();
    }

    private function __construct() {}
}
