<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * FLOREX refused a paid order. The refund is issued inside the rejecting
 * transaction, not by a listener - a customer must never be left out of pocket
 * because a queued job failed.
 */
class OrderRejected implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Order $order,
        public readonly string $reason,
    ) {}
}
