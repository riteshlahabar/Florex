<?php

declare(strict_types=1);

namespace Florex\Notifications\Repositories;

use DateTimeInterface;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\ScheduledNotification;
use Illuminate\Database\Eloquent\Collection;

/**
 * Pending future sends.
 *
 * A row rather than a delayed queue job, because a cancelled order must
 * reliably stop its reminder and a job already on the queue cannot be recalled.
 */
class ScheduledNotificationRepository
{
    /**
     * Idempotent on (event, order): confirming an order twice must not schedule
     * two reminders.
     */
    public function schedule(NotificationEvent $event, int $orderId, DateTimeInterface $sendAt): ScheduledNotification
    {
        return ScheduledNotification::query()->updateOrCreate(
            ['event' => $event->value, 'order_id' => $orderId],
            ['send_at' => $sendAt, 'sent_at' => null, 'cancelled_at' => null],
        );
    }

    /**
     * Rows whose time has come and which have neither sent nor been cancelled.
     *
     * @return Collection<int, ScheduledNotification>
     */
    public function due(DateTimeInterface $now, int $limit): Collection
    {
        return ScheduledNotification::query()
            ->whereNull('sent_at')
            ->whereNull('cancelled_at')
            ->where('send_at', '<=', $now)
            ->with('order')
            ->orderBy('send_at')
            ->limit($limit)
            ->get();
    }

    public function markSent(ScheduledNotification $scheduled): void
    {
        $scheduled->update(['sent_at' => now()]);
    }

    /**
     * @return int the number of pending rows that were cancelled
     */
    public function cancelPendingForOrder(int $orderId): int
    {
        return ScheduledNotification::query()
            ->where('order_id', $orderId)
            ->whereNull('sent_at')
            ->whereNull('cancelled_at')
            ->update(['cancelled_at' => now()]);
    }

    /**
     * Overdue and still unsent - the admin screen reads this as a scheduler
     * health check, because a growing pile means schedule:run has stopped.
     */
    public function overdueCount(DateTimeInterface $before): int
    {
        return ScheduledNotification::query()
            ->whereNull('sent_at')
            ->whereNull('cancelled_at')
            ->where('send_at', '<', $before)
            ->count();
    }
}
