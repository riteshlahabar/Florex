<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderPaymentFailed;

/**
 * Tells the customer a payment did not go through, once per order however many
 * attempts fail: the idempotency key has nothing about the attempt in it.
 */
class NotifyOrderPaymentFailed
{
    public function __construct(private readonly SendNotificationAction $send) {}

    public function handle(OrderPaymentFailed $event): void
    {
        $this->send->handle(OrderNotificationContext::for(NotificationEvent::PaymentFailed, $event->order));
    }
}
