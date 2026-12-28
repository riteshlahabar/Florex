<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A failed delivery was moved to another date or slot. The order already
 * carries the new ones.
 */
class OrderRescheduled implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly Order $order) {}
}
