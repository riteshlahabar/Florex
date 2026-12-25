<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Models\ScheduledNotification;
use Florex\Notifications\Repositories\ScheduledNotificationRepository;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Actions\GetDeliveryAttemptNumberAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;

/**
 * Sends the reminders whose time has come. Runs on the scheduler, every five
 * minutes.
 *
 * **If the scheduler is not running, reminders silently never send.** Nothing
 * errors; the only symptom is customers missing deliveries. The admin screen
 * reads `overdueCount()` as the health check for exactly that.
 *
 * A row is marked sent whether or not it was still appropriate to send. An
 * order that left a deliverable state between scheduling and now is skipped,
 * because `cancelPendingForOrder` races a long queue run and a second safety
 * net costs one enum check.
 */
class DispatchDueNotificationsAction
{
    /**
     * A tick's worth of work. Capped so one overdue backlog - a scheduler that
     * was down overnight - cannot load every pending row into one process.
     */
    private const BATCH = 200;

    public function __construct(
        private readonly ScheduledNotificationRepository $scheduled,
        private readonly SendNotificationAction $send,
        private readonly GetDeliveryAttemptNumberAction $attemptNumber,
    ) {}

    /**
     * @return int the number of rows dispatched
     */
    public function handle(): int
    {
        $dispatched = 0;

        foreach ($this->scheduled->due(now(), self::BATCH) as $row) {
            $this->scheduled->markSent($row);

            if ($this->dispatch($row)) {
                $dispatched++;
            }
        }

        return $dispatched;
    }

    private function dispatch(ScheduledNotification $row): bool
    {
        $order = $row->order;
        $event = NotificationEvent::tryFrom($row->event);

        if (! $order instanceof Order || $event === null || ! $this->stillDeliverable($order)) {
            return false;
        }

        // A rescheduled delivery gets a reminder of its own.
        $this->send->handle(OrderNotificationContext::for($event, $order, attempt: $this->attemptNumber->handle($order)));

        return true;
    }

    /**
     * Reminding somebody about an order FLOREX is no longer going to deliver is
     * worse than not reminding them at all.
     */
    private function stillDeliverable(Order $order): bool
    {
        return in_array($order->status, [
            OrderStatus::Confirmed,
            OrderStatus::Processing,
            OrderStatus::QualityCheck,
            OrderStatus::Packed,
            OrderStatus::DeliveryAssigned,
            OrderStatus::Dispatched,
        ], true);
    }
}
