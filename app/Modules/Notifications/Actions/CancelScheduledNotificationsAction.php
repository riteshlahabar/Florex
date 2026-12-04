<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Repositories\ScheduledNotificationRepository;
use Florex\Orders\Models\Order;

/**
 * Stops an order's pending reminders.
 *
 * Called when an order is cancelled or rejected. This is why reminders are rows
 * and not delayed queue jobs: a job already on the queue cannot be recalled, so
 * a cancelled order would still have reminded the customer to expect flowers.
 */
class CancelScheduledNotificationsAction
{
    public function __construct(private readonly ScheduledNotificationRepository $scheduled) {}

    /**
     * @return int the number of pending reminders cancelled
     */
    public function handle(Order $order): int
    {
        return $this->scheduled->cancelPendingForOrder((int) $order->getKey());
    }
}
