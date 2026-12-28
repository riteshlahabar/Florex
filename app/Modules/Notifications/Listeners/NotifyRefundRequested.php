<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Payments\Events\RefundRequested;

/**
 * Tells the customer staff have started a refund, with the reason they gave.
 */
class NotifyRefundRequested
{
    public function __construct(private readonly SendNotificationAction $send) {}

    public function handle(RefundRequested $event): void
    {
        $this->send->handle(OrderNotificationContext::forRefund(
            NotificationEvent::RefundRequested,
            $event->refund,
            ['reason' => (string) $event->refund->reason],
        ));
    }
}
