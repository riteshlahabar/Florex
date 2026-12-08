<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\ProductVariant;

/**
 * Takes sold quantities off variant stock. Called when an order is **confirmed**,
 * never when it is placed: rule 5 means a placed order is a request, and only an
 * admin accepting it makes it a sale. A rejected order never reaches here, so
 * its stock is never spent.
 *
 * Takes a plain `variantId => quantity` map rather than an Order, so Catalog
 * does not have to know what an order is - Orders already depends on Catalog
 * and the arrow must not point both ways.
 *
 * Rows are locked in id order before they are read. Two admins working the
 * confirmation queue at the same moment on the same flower would otherwise both
 * read the old count, and the second write would quietly restore the stock the
 * first one spent - and swallow the low-stock alert with it.
 */
class DeductVariantStockAction
{
    public function __construct(private readonly FlagLowStockAction $flagLowStock) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity sold
     */
    public function handle(array $quantities): void
    {
        if ($quantities === []) {
            return;
        }

        $variants = ProductVariant::query()
            ->whereKey(array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($variants as $variant) {
            $this->deduct($variant, (int) ($quantities[$variant->getKey()] ?? 0));
        }
    }

    /**
     * Floored at zero. Stock does not gate selling, so a variant can be sold
     * past what was recorded - and a negative count would be a number no
     * admin screen, export or alert could say anything sensible about.
     */
    private function deduct(ProductVariant $variant, int $quantity): void
    {
        $before = (int) $variant->stock;
        $after = max(0, $before - max(0, $quantity));

        if ($after === $before) {
            return;
        }

        $variant->stock = $after;
        $variant->save();

        $this->flagLowStock->handle($variant, $before, $after);
    }
}
