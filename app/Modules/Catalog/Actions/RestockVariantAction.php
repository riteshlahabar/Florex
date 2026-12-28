<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Puts stock back when a confirmed order is cancelled before work on it
 * started - the flowers were deducted but never used.
 */
class RestockVariantAction
{
    public function __construct(
        private readonly ProductVariantRepository $variants,
        private readonly MoveStockAction $moveStock,
    ) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     * @param  string|null  $orderNumber  shown in the stock history
     */
    public function handle(array $quantities, ?string $orderNumber = null): void
    {
        $variants = $this->variants->lockForUpdate(array_keys($quantities));

        $changes = [];

        foreach ($variants as $variant) {
            $changes[] = new StockChange(
                $variant,
                StockMovementType::Restocked,
                stock: (int) $variant->stock + max(0, (int) ($quantities[$variant->getKey()] ?? 0)),
                reserved: (int) $variant->reserved_stock,
            );
        }

        $this->moveStock->handle($changes, $orderNumber);
    }
}
