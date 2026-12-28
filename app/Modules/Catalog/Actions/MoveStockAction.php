<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Data\StockChange;
use Florex\Catalog\Repositories\StockMovementRepository;
use Illuminate\Support\Facades\Auth;

/**
 * **The one place a variant's stock or reserved stock is written.** Saves the
 * new figures and adds a line to the stock history for each, so the two can
 * never disagree.
 *
 * Runs inside the caller's transaction, on rows the caller has locked in id
 * order. It locks nothing more and adds one insert, whatever the number of
 * variants. A change that changes nothing is dropped.
 */
class MoveStockAction
{
    public function __construct(private readonly StockMovementRepository $movements) {}

    /**
     * @param  array<int, StockChange>  $changes
     * @param  string|null  $orderNumber  the order that caused them
     */
    public function handle(array $changes, ?string $orderNumber = null): void
    {
        $rows = [];

        foreach ($changes as $change) {
            if (! $change->isChange()) {
                continue;
            }

            $variant = $change->variant;

            // Built before the save, while the variant has its old figures.
            $rows[] = [
                'product_variant_id' => (int) $variant->getKey(),
                'sku' => (string) $variant->sku,
                'type' => $change->type->value,
                'stock_change' => $change->stockDifference(),
                'reserved_change' => $change->reservedDifference(),
                'stock_after' => $change->stock,
                'reserved_after' => $change->reserved,
                'reason' => $change->reason,
                'remarks' => $change->remarks,
                'order_number' => $orderNumber,
                'admin_user_id' => $change->type->isByOrder() ? null : $this->signedInAdminId(),
            ];

            $variant->forceFill(['stock' => $change->stock, 'reserved_stock' => $change->reserved])->save();
        }

        if ($rows !== []) {
            $this->movements->add($rows);
        }
    }

    /**
     * Nobody, when a command on the server did it.
     */
    private function signedInAdminId(): ?int
    {
        $id = Auth::guard('admin')->id();

        return $id === null ? null : (int) $id;
    }
}
