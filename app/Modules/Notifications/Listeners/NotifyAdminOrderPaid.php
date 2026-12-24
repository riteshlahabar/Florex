<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderConfirmed;

/**
 * A verified payment confirmed an order by itself, so nobody at FLOREX has
 * seen it yet: operations is told there is a paid order to start. An order an
 * admin confirmed needs no alert.
 */
class NotifyAdminOrderPaid
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(OrderConfirmed $event): void
    {
        if ($event->order->confirmed_by !== null) {
            return;
        }

        $this->alertAdmin->handle(
            NotificationEvent::AdminPaymentReceived,
            OrderNotificationContext::variables($event->order),
            (int) $event->order->getKey(),
        );
    }
}
