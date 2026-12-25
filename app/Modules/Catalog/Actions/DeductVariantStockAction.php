<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Enums\StockMovementType;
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
 * New orders card at the same moment on the same flower would otherwise both
 * read the old count, and the second write would quietly restore the stock the
 * first one spent - and swallow the low-stock alert with it.
 */
class DeductVariantStockAction
{
    public function __construct(
        private readonly FlagLowStockAction $flagLowStock,
        private readonly ProductVariantRepository $variants,
        private readonly MoveStockAction $moveStock,
    ) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity sold
     * @param  string|null  $orderNumber  shown in the stock history
     */
    public function handle(array $quantities, ?string $orderNumber = null): void
    {
        if ($quantities === []) {
            return;
        }

        $variants = $this->variants->lockForUpdate(array_keys($quantities));
        $changes = [];
        $before = [];

        foreach ($variants as $variant) {
            $before[$variant->getKey()] = (int) $variant->stock;
            $changes[] = $this->sale($variant, max(0, (int) ($quantities[$variant->getKey()] ?? 0)));
        }

        $this->moveStock->handle($changes, $orderNumber);

        foreach ($variants as $variant) {
            $this->flagLowStock->handle($variant, $before[$variant->getKey()], (int) $variant->stock);
        }
    }

    /**
     * Turns the order's reservation into a deduction. Floored at zero: orders
     * are checked against available stock when placed, but an old count may be
     * lower than what was sold, and a negative count means nothing to anyone.
     */
    private function sale(ProductVariant $variant, int $quantity): StockChange
    {
        return new StockChange(
            $variant,
            StockMovementType::Sold,
            stock: max(0, (int) $variant->stock - $quantity),
            // The order was holding these units; the hold becomes the sale.
            reserved: max(0, (int) $variant->reserved_stock - $quantity),
        );
    }
}
