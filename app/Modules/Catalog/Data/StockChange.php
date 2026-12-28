<?php

declare(strict_types=1);

namespace Florex\Catalog\Data;

use Florex\Catalog\Enums\StockMovementType;
use Florex\Catalog\Models\ProductVariant;

/**
 * New stock figures for one variant, and why. MoveStockAction saves them on the
 * variant and adds the line to the stock history; nothing else writes stock.
 */
final readonly class StockChange
{
    /**
     * @param  ProductVariant  $variant  still holding its old figures, its row locked by the caller
     * @param  int  $stock  units on hand afterwards
     * @param  int  $reserved  units held for orders afterwards
     */
    public function __construct(
        public ProductVariant $variant,
        public StockMovementType $type,
        public int $stock,
        public int $reserved,
        public ?string $reason = null,
        public ?string $remarks = null,
    ) {}

    public function stockDifference(): int
    {
        return $this->stock - (int) $this->variant->stock;
    }

    public function reservedDifference(): int
    {
        return $this->reserved - (int) $this->variant->reserved_stock;
    }

    public function isChange(): bool
    {
        return $this->stockDifference() !== 0 || $this->reservedDifference() !== 0;
    }
}
