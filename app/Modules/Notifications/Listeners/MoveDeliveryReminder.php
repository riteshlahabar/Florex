<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\CancelScheduledNotificationsAction;
use Florex\Notifications\Actions\ScheduleDeliveryReminderAction;
use Florex\Orders\Events\OrderRescheduled;

/**
 * A rescheduled delivery is reminded about the day before its new date. The old
 * reminder is cancelled first: when the new one is already too late to send,
 * scheduling leaves the old row as it was.
 */
class MoveDeliveryReminder
{
    public function __construct(
        private readonly CancelScheduledNotificationsAction $cancelScheduled,
        private readonly ScheduleDeliveryReminderAction $scheduleReminder,
    ) {}

    public function handle(OrderRescheduled $event): void
    {
        $this->cancelScheduled->handle($event->order);
        $this->scheduleReminder->handle($event->order);
    }
}
