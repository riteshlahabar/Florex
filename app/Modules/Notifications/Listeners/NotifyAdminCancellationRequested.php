<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderCancellationRequested;

/**
 * A customer asks to cancel an order that is already being prepared; it goes on
 * until staff decide.
 */
class NotifyAdminCancellationRequested
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(OrderCancellationRequested $event): void
    {
        $this->alertAdmin->handle(
            NotificationEvent::AdminCancellationRequested,
            [...OrderNotificationContext::variables($event->order), 'reason' => $event->reason],
            (int) $event->order->getKey(),
            // Asked again after staff declined it: a request of its own.
            reference: 'request:'.$event->order->cancellation_requested_at?->format('YmdHis'),
        );
    }
}
