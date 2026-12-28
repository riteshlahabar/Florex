<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

class OrderStatusAdvanced implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
    ) {}
}
