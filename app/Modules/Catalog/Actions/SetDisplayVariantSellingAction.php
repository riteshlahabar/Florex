<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;

/**
 * The products sheet's unit, minimum quantity, quantity step and stems per
 * pack. A sheet row describes the variant the product quotes (its price, MRP
 * and stock are that variant's), so they are set on that same variant -
 * exporting and importing a file back changes nothing. A product with no active
 * variant has no price to describe, and is left alone.
 */
class SetDisplayVariantSellingAction
{
    public function __construct(
        private readonly GetDisplayVariantAction $displayVariant,
        private readonly SaveProductVariantAction $saveVariant,
    ) {}

    /**
     * @param  array{unit?: VariantUnit, min_quantity?: int, quantity_step?: int, stems_per_pack?: int|null}  $attributes
     */
    public function handle(Product $product, array $attributes): void
    {
        $variant = $attributes === [] ? null : $this->displayVariant->handle($product);

        if ($variant === null) {
            return;
        }

        $changed = array_filter(
            $attributes,
            fn (mixed $value, string $column): bool => $variant->getAttribute($column) !== $value,
            ARRAY_FILTER_USE_BOTH,
        );

        if ($changed !== []) {
            $this->saveVariant->handle($product, $variant, $changed);
        }
    }
}
