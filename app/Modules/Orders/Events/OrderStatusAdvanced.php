<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;

class OrderStatusAdvanced
{
    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $from,
        public readonly OrderStatus $to,
    ) {}
}
