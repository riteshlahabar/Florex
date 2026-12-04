<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\CancelScheduledNotificationsAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderRejected;

/**
 * FLOREX refused a paid order, and the refund was issued inside the rejecting
 * transaction.
 *
 * This is the notification it is least acceptable to lose: the customer has
 * been charged and refunded without being told, which arrives as a support call
 * instead of a log entry. The reason is passed through as a merge variable, so
 * the message can say why.
 */
class NotifyOrderRejected
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly CancelScheduledNotificationsAction $cancelScheduled,
    ) {}

    public function handle(OrderRejected $event): void
    {
        $this->cancelScheduled->handle($event->order);

        $this->send->handle(OrderNotificationContext::for(
            NotificationEvent::OrderRejected,
            $event->order,
            ['reason' => $event->reason],
        ));
    }
}
