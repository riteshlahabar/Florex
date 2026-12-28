<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * A verified payment was recorded on an order. `$late` means the order had
 * already expired or been cancelled, so it is not going ahead and staff have to
 * return the money (LatePayment).
 */
class OrderPaid implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Order $order,
        public readonly bool $late = false,
    ) {}
}
