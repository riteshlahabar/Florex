<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderCancelled;

/**
 * A customer cancelled an order. Staff who cancel one themselves know already.
 */
class NotifyAdminOrderCancelled
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(OrderCancelled $event): void
    {
        if (! $event->byCustomer) {
            return;
        }

        $this->alertAdmin->handle(
            NotificationEvent::AdminOrderCancelled,
            [...OrderNotificationContext::variables($event->order), 'reason' => $event->reason ?? 'none given'],
            (int) $event->order->getKey(),
        );
    }
}
