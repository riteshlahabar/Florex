<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductVariantRepository;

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
    public function __construct(
        private readonly FlagLowStockAction $flagLowStock,
        private readonly ProductVariantRepository $variants,
    ) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity sold
     */
    public function handle(array $quantities): void
    {
        if ($quantities === []) {
            return;
        }

        $variants = $this->variants->lockForUpdate(array_keys($quantities));

        foreach ($variants as $variant) {
            $this->deduct($variant, (int) ($quantities[$variant->getKey()] ?? 0));
        }
    }

    /**
     * Turns the order's reservation into a deduction. Floored at zero: orders
     * are checked against available stock when placed, but an admin may lower
     * a count afterwards, and a negative count means nothing to anyone.
     */
    private function deduct(ProductVariant $variant, int $quantity): void
    {
        $quantity = max(0, $quantity);
        $before = (int) $variant->stock;
        $after = max(0, $before - $quantity);

        // The order was holding these units; the hold becomes the sale.
        $variant->reserved_stock = max(0, (int) $variant->reserved_stock - $quantity);
        $variant->stock = $after;
        $variant->save();

        if ($after === $before) {
            return;
        }

        $this->flagLowStock->handle($variant, $before, $after);
    }
}
