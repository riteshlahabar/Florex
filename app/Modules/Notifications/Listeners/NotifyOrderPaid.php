<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderPaid;

/**
 * Tells the customer their payment arrived. One that came too late says so: the
 * order is not going ahead, and whether to refund is for staff to decide.
 */
class NotifyOrderPaid
{
    public function __construct(private readonly SendNotificationAction $send) {}

    public function handle(OrderPaid $event): void
    {
        $this->send->handle(OrderNotificationContext::for(
            NotificationEvent::PaymentSuccess,
            $event->order,
            ['message' => $event->late
                ? 'It reached us after the order had ended, so the order is not going ahead. FLOREX will check the payment and contact you.'
                : 'Your order is confirmed.'],
        ));
    }
}
