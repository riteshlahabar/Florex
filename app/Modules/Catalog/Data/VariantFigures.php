<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Models\ProductVariant;

/**
 * A variant's price, MRP and stock at one moment, as staff read them. All null
 * when there is no variant: before one is added, or after it is deleted.
 */
final readonly class VariantFigures
{
    private function __construct(
        public ?string $price = null,
        public ?string $mrp = null,
        public ?string $stock = null,
    ) {}

    public static function none(): self
    {
        return new self;
    }

    public static function of(ProductVariant $variant): self
    {
        return new self(
            price: $variant->price_paise?->format(),
            mrp: $variant->mrp_paise?->format(),
            stock: (string) (int) $variant->stock,
        );
    }
}
