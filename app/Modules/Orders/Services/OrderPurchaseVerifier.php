<?php

declare(strict_types=1);

namespace Florex\Orders\Services;

use Florex\Catalog\Contracts\VerifiesPurchase;
use Florex\Orders\Repositories\OrderRepository;

/**
 * Orders' answer to Catalog's purchase question. Bound to the contract in
 * OrdersServiceProvider.
 */
class OrderPurchaseVerifier implements VerifiesPurchase
{
    public function __construct(private readonly OrderRepository $orders) {}

    public function deliveredOrderIdFor(int $userId, int $productId): ?int
    {
        return $this->orders->deliveredOrderIdContainingProduct($userId, $productId);
    }
}
