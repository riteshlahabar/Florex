<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;

class OrderCancelled
{
    public function __construct(
        public readonly Order $order,
        public readonly ?string $reason = null,
    ) {}
}
