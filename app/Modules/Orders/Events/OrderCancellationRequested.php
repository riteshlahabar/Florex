<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * The customer asks to cancel an order FLOREX has already started on. Staff
 * approve or decline it.
 */
class OrderCancellationRequested implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Order $order,
        public readonly string $reason,
    ) {}
}
