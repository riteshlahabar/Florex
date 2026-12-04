<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\ScheduleDeliveryReminderAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderConfirmed;

/**
 * Rule 5 acceptance: FLOREX has the stock and the order is now a sale.
 *
 * This is also where the day-before delivery reminder is scheduled. Confirmation
 * is the right moment - scheduling at placement would mean cancelling a reminder
 * for every order that is rejected, and scheduling later would mean orders
 * confirmed close to their delivery date never got one.
 */
class NotifyOrderConfirmed
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly ScheduleDeliveryReminderAction $scheduleReminder,
    ) {}

    public function handle(OrderConfirmed $event): void
    {
        $this->send->handle(
            OrderNotificationContext::for(NotificationEvent::OrderConfirmed, $event->order),
        );

        $this->scheduleReminder->handle($event->order);
    }
}
