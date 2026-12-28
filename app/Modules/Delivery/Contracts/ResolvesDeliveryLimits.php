<?php

declare(strict_types=1);

namespace Florex\Delivery\Contracts;

use Florex\Delivery\Data\DeliveryLimits;

/**
 * Whose products a date or slot question is about. Delivery declares it and
 * Orders answers it, so Delivery does not depend on Catalog or Cart.
 */
interface ResolvesDeliveryLimits
{
    /** The booking rules of one product, or null when it is not on sale. */
    public function forProduct(string $slug): ?DeliveryLimits;

    /** The booking rules of what is in a customer's cart. */
    public function forCartOf(int $userId): DeliveryLimits;
}
