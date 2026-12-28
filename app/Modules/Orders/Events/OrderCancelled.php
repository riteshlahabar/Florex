<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderCancelled implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Order $order,
        public readonly ?string $reason = null,
        // Staff are told about a cancellation only when they did not make it.
        public readonly bool $byCustomer = false,
    ) {}
}
