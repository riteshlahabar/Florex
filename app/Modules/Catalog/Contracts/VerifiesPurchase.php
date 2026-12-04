<?php

declare(strict_types=1);

namespace Florex\Catalog\Contracts;

/**
 * "Has this customer actually received this product?" - the question behind a
 * verified review badge.
 *
 * The interface lives in Catalog and is implemented in Orders, deliberately.
 * Orders already depends on Catalog (placement re-prices through
 * ProductVariantRepository); having Catalog reach back into Orders would make
 * that a cycle. Inverting it keeps the dependency one-way: Catalog declares what
 * it needs, Orders supplies it, and Catalog still knows nothing about orders.
 */
interface VerifiesPurchase
{
    /**
     * The id of a delivered order in which this customer received this product,
     * or null if there is none. An id rather than a boolean so a review can be
     * tied to the order that earned it.
     */
    public function deliveredOrderIdFor(int $userId, int $productId): ?int;
}
