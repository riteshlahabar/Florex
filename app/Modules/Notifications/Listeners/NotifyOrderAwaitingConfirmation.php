<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderAwaitingConfirmation;

/**
 * The order is paid and waiting for a human at FLOREX to accept it - rule 5.
 *
 * Two notifications, and both matter:
 *
 * - the customer is told the order was **received**, never "confirmed", because
 *   it is not a sale yet;
 * - operations is alerted that the confirmation queue has something in it. An
 *   unattended queue is paying customers waiting, and nothing else in the
 *   system tells anyone.
 */
class NotifyOrderAwaitingConfirmation
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly SendAdminAlertAction $alertAdmin,
    ) {}

    public function handle(OrderAwaitingConfirmation $event): void
    {
        $this->send->handle(
            OrderNotificationContext::for(NotificationEvent::OrderPlaced, $event->order),
        );

        $this->alertAdmin->handle(
            NotificationEvent::AdminOrderAwaitingConfirmation,
            OrderNotificationContext::variables($event->order),
            (int) $event->order->getKey(),
        );
    }
}
