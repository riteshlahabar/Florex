<?php

declare(strict_types=1);

namespace Florex\Catalog\Actions;

use Florex\Catalog\Repositories\ProductVariantRepository;

/**
 * Gives back the stock an unconfirmed order was holding (rejected, cancelled
 * before confirmation, or expired). Floored at zero, never below.
 */
class ReleaseVariantStockAction
{
    public function __construct(private readonly ProductVariantRepository $variants) {}

    /**
     * @param  array<int, int>  $quantities  variant id => quantity
     */
    public function handle(array $quantities): void
    {
        $variants = $this->variants->lockForUpdate(array_keys($quantities));

        foreach ($variants as $variant) {
            $variant->reserved_stock = max(0, (int) $variant->reserved_stock - (int) ($quantities[$variant->getKey()] ?? 0));
            $variant->save();
        }
    }
}
