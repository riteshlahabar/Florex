<?php

declare(strict_types=1);

namespace Florex\Offers\Support;

use Florex\Catalog\Data\CategorySelection;
use Florex\Offers\Data\CouponLine;
use Florex\Offers\Enums\CouponScope;
use Florex\Offers\Models\Coupon;

/**
 * Which cart lines a coupon takes money off: its products or categories, and
 * not those already sold below their MRP when it does not combine with offers.
 * An offer collection gives no discount of its own, so the lower price is the
 * only "offer" there is to combine with.
 */
final class CouponCoverage
{
    /** A coupon with no limit: the whole cart, whatever is in it. */
    public static function isEverything(Coupon $coupon): bool
    {
        return self::scope($coupon) === CouponScope::All && self::combines($coupon);
    }

    /**
     * @param  array<int|string, CouponLine>  $lines
     * @return array<int|string, CouponLine> the covered ones, keys kept
     */
    public static function covered(Coupon $coupon, array $lines): array
    {
        $config = $coupon->scope_config ?? [];
        $productIds = array_map('intval', (array) ($config['product_ids'] ?? []));
        $categoryIds = CategorySelection::fromConfig($config);

        return array_filter($lines, fn (CouponLine $line): bool => (self::combines($coupon) || ! $line->isBelowMrp)
            && match (self::scope($coupon)) {
                CouponScope::All => true,
                CouponScope::Category => in_array($line->categoryId, $categoryIds, true),
                CouponScope::Manual => in_array($line->productId, $productIds, true),
            });
    }

    /** A coupon just made in memory has no column defaults yet. */
    private static function scope(Coupon $coupon): CouponScope
    {
        return $coupon->applies_to ?? CouponScope::All;
    }

    private static function combines(Coupon $coupon): bool
    {
        return $coupon->combines_with_offers !== false;
    }

    private function __construct() {}
}
