<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Holds stock for a placed order until it is confirmed, rejected, cancelled or
 * expires. Rows are locked in id order and checked against what is still
 * available (stock minus other orders' holds), so two customers can never be
 * sold the same last bunch. Runs inside the placing transaction: a refusal
 * rolls everything back.
 */
class ReserveVariantStockAction
{
    public function __construct(
        private readonly ProductVariantRepository $variants,
        private readonly MoveStockAction $moveStock,
    ) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     * @param  string|null  $orderNumber  shown in the stock history
     *
     * @throws OutOfStockException
     */
    public function handle(array $quantities, ?string $orderNumber = null): void
    {
        $variants = $this->variants->lockForUpdate(array_keys($quantities), ['product:id,name']);
        $changes = [];

        foreach ($variants as $variant) {
            $wanted = (int) ($quantities[$variant->getKey()] ?? 0);
            $available = $variant->availableStock();

            if ($wanted > $available) {
                throw OutOfStockException::for(trim($variant->product?->name.' - '.$variant->name, ' -'), $available);
            }

            $changes[] = new StockChange(
                $variant,
                StockMovementType::Reserved,
                stock: (int) $variant->stock,
                reserved: (int) $variant->reserved_stock + $wanted,
            );
        }

        $this->moveStock->handle($changes, $orderNumber);
    }
}
