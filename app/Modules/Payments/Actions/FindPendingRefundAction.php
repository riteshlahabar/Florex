<?php

declare(strict_types=1);

namespace Florex\Payments\Actions;

use Florex\Payments\Models\Refund;
use Florex\Payments\Repositories\RefundRepository;

/**
 * The newest refund still pending on an order's payments, or null.
 */
class FindPendingRefundAction
{
    public function __construct(private readonly RefundRepository $refunds) {}

    public function handle(int $orderId): ?Refund
    {
        return $this->refunds->pendingForOrder($orderId);
    }
}
