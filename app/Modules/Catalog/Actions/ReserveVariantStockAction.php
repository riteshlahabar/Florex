<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Exceptions\OutOfStockException;
use Florex\Catalog\Models\ProductVariant;

/**
 * Holds stock for a placed order until it is confirmed, rejected, cancelled or
 * expires. Rows are locked in id order and checked against what is still
 * available (stock minus other orders' holds), so two customers can never be
 * sold the same last bunch. Runs inside the placing transaction: a refusal
 * rolls everything back.
 */
class ReserveVariantStockAction
{
    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     *
     * @throws OutOfStockException
     */
    public function handle(array $quantities): void
    {
        $variants = ProductVariant::query()
            ->with('product:id,name')
            ->whereKey(array_keys($quantities))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($variants as $variant) {
            $wanted = (int) ($quantities[$variant->getKey()] ?? 0);
            $available = (int) $variant->stock - (int) $variant->reserved_stock;

            if ($wanted > $available) {
                throw OutOfStockException::for(trim($variant->product?->name.' - '.$variant->name, ' -'), $available);
            }

            $variant->reserved_stock = (int) $variant->reserved_stock + $wanted;
            $variant->save();
        }
    }
}
