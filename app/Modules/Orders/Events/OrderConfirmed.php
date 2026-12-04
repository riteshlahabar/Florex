<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;

/**
 * Rule 5 acceptance. Notifications tells the customer and schedules the
 * day-before delivery reminder.
 */
class OrderConfirmed
{
    public function __construct(public readonly Order $order) {}
}
