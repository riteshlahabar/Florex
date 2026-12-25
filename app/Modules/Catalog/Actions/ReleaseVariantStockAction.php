<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Gives back the stock an unconfirmed order was holding (rejected, cancelled
 * before confirmation, or expired). Floored at zero, never below.
 */
class ReleaseVariantStockAction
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
                StockMovementType::Released,
                stock: (int) $variant->stock,
                reserved: max(0, (int) $variant->reserved_stock - (int) ($quantities[$variant->getKey()] ?? 0)),
            );
        }

        $this->moveStock->handle($changes, $orderNumber);
    }
}
