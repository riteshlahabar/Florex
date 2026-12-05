<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\ScheduledNotification;
use Florex\Notifications\Repositories\ScheduledNotificationRepository;
use Florex\Orders\Models\Order;

/**
 * Schedules the day-before delivery reminder for a confirmed order.
 *
 * FLOREX is an advance pre-booking business: a customer books days or weeks
 * ahead and will forget. This reminder is the single most valuable notification
 * in the system, which is why it is a scheduled row rather than a reaction.
 *
 * The hour is **IST**, read from an admin setting. Computing it from a UTC clock
 * would drift the reminder across midnight for every evening hour, sending it
 * on the delivery day itself.
 *
 * A delivery so close that the day-before moment has already passed gets **no**
 * reminder rather than an immediate one - rule 1's minimum lead time normally
 * prevents it, but an admin shortening the lead time must not blast reminders
 * for orders already in flight.
 */
class ScheduleDeliveryReminderAction
{
    public const HOUR_SETTING = 'notifications.reminder_hour';

    private const DEFAULT_HOUR = 18;

    public function __construct(
        private readonly ScheduledNotificationRepository $scheduled,
        private readonly SettingsRepository $settings,
    ) {}

    public function handle(Order $order): ?ScheduledNotification
    {
        if ($order->delivery_date === null) {
            return null;
        }

        $sendAt = $this->sendAt($order);

        if ($sendAt->isPast()) {
            return null;
        }

        return $this->scheduled->schedule(
            NotificationEvent::DeliveryReminder,
            (int) $order->getKey(),
            $sendAt,
        );
    }

    /**
     * The day before the delivery date, at the configured IST hour.
     *
     * Returned in IST and stored as-is, because `app.timezone` is
     * `Asia/Kolkata`: Eloquent writes and reads every datetime in that zone, so
     * converting to UTC first would store 12:30 and have it read back as 12:30
     * **IST** - the reminder would arrive at lunchtime. `due()` compares against
     * `now()`, which is in the same zone, so the two agree.
     */
    private function sendAt(Order $order): CarbonImmutable
    {
        $hour = $this->settings->integer(self::HOUR_SETTING, self::DEFAULT_HOUR);
        $hour = max(0, min(23, $hour));

        return Dates::ist($order->delivery_date)
            ->startOfDay()
            ->subDay()
            ->setTime($hour, 0);
    }
}
