<?php

declare(strict_types=1);

namespace Florex\Offers\Data;

use App\Support\Money;
use Florex\Catalog\Models\ProductVariant;

/**
 * What a coupon needs to know about one cart line to decide if it covers it.
 */
final readonly class CouponLine
{
    public function __construct(
        public int $productId,
        public int $categoryId,
        public Money $total,
        public bool $isBelowMrp = false,
    ) {}

    /** At the live price: what the line would cost now. */
    public static function of(ProductVariant $variant, int $quantity): self
    {
        return new self(
            productId: (int) $variant->product_id,
            categoryId: (int) $variant->product?->category_id,
            total: $variant->price_paise->times($quantity),
            isBelowMrp: $variant->mrp_paise !== null && $variant->mrp_paise->paise > $variant->price_paise->paise,
        );
    }
}
