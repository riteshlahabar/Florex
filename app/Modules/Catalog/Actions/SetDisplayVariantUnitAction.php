<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Enums\VariantUnit;
use Florex\Catalog\Models\Product;

/**
 * The products sheet's Unit column. A sheet row describes the variant the
 * product quotes (its price, MRP and stock are that variant's), so the unit is
 * set on that same variant - exporting and importing a file back changes
 * nothing. A product with no active variant has no price to describe, and is
 * left alone.
 */
class SetDisplayVariantUnitAction
{
    public function __construct(
        private readonly GetDisplayVariantAction $displayVariant,
        private readonly SaveProductVariantAction $saveVariant,
    ) {}

    public function handle(Product $product, VariantUnit $unit): void
    {
        $variant = $this->displayVariant->handle($product);

        if ($variant !== null && VariantUnit::of($variant->unit) !== $unit) {
            $this->saveVariant->handle($product, $variant, ['unit' => $unit->value]);
        }
    }
}
