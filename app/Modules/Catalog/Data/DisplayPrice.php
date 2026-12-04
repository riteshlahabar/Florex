<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use App\Support\Money;
use Florex\Catalog\Models\ProductVariant;

/**
 * What a product card and a product page show as the price: which variant is
 * displayed, its price, its strike-through MRP, and the discount.
 *
 * The discount percentage is **derived here and never stored**, so the figure on
 * a card, on the product page and in the API cannot disagree.
 */
final readonly class DisplayPrice
{
    public function __construct(
        public ProductVariant $variant,
        public Money $price,
        public ?Money $mrp,
        public int $discountPercent,
    ) {}

    public static function forVariant(ProductVariant $variant): self
    {
        $price = $variant->price_paise;
        $mrp = $variant->mrp_paise;

        return new self($variant, $price, $mrp, self::percentOff($price, $mrp));
    }

    public function hasDiscount(): bool
    {
        return $this->discountPercent > 0;
    }

    /**
     * @return array{variant_id: int, price: array{paise: int, display: string}, mrp: array{paise: int, display: string}|null, discount_percent: int, has_discount: bool}
     */
    public function toArray(): array
    {
        return [
            'variant_id' => $this->variant->id,
            'price' => $this->price->toArray(),
            'mrp' => $this->mrp?->toArray(),
            'discount_percent' => $this->discountPercent,
            'has_discount' => $this->hasDiscount(),
        ];
    }

    /**
     * Rounded down, so a 19.8% saving is never advertised as 20%.
     */
    private static function percentOff(Money $price, ?Money $mrp): int
    {
        if ($mrp === null || $mrp->paise <= 0 || $mrp->paise <= $price->paise) {
            return 0;
        }

        return (int) floor((($mrp->paise - $price->paise) * 100) / $mrp->paise);
    }
}
