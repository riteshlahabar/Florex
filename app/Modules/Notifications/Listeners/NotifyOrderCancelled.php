<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\CancelScheduledNotificationsAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderCancelled;

/**
 * The order was cancelled, by the customer or by an admin.
 *
 * Pending reminders are cancelled **first**. A cancelled order that still
 * reminds the customer to expect flowers tomorrow is the exact failure the
 * scheduled-notifications table exists to prevent.
 */
class NotifyOrderCancelled
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly CancelScheduledNotificationsAction $cancelScheduled,
    ) {}

    public function handle(OrderCancelled $event): void
    {
        $this->cancelScheduled->handle($event->order);

        $this->send->handle(OrderNotificationContext::for(
            NotificationEvent::OrderCancelled,
            $event->order,
            ['reason' => (string) $event->reason],
        ));
    }
}
