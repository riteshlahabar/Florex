<?php

declare(strict_types=1);

namespace Florex\Catalog\Events;

use Florex\Catalog\Models\ProductVariant;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A stock change just took a variant down across the low-stock threshold.
 *
 * Raised once per crossing, not on every change below it, so operations hears
 * when a variant becomes a problem rather than on every sale afterwards.
 *
 * Dispatched after commit: an order confirmation that rolls back, or a variant
 * save that fails, must not alert anyone about stock that was never spent.
 */
class VariantStockLow implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly ProductVariant $variant,
        public readonly int $stock,
        public readonly int $threshold,
    ) {}
}
