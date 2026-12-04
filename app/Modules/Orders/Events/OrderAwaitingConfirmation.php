<?php

declare(strict_types=1);

namespace Florex\Orders\Events;

use Florex\Orders\Models\Order;

/**
 * The order is paid and waiting for a human at FLOREX to accept it - rule 5.
 * Notifications tells the customer the order was received (never "confirmed")
 * and raises the admin confirmation-queue alert.
 */
class OrderAwaitingConfirmation
{
    public function __construct(public readonly Order $order) {}
}
