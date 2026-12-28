<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Events\OrderPaid;

/**
 * Money arrived without anybody at FLOREX seeing it: a new paid order to start,
 * or a payment that came after its order had ended and has to be returned.
 */
class NotifyAdminOrderPaid
{
    public function __construct(private readonly SendAdminAlertAction $alertAdmin) {}

    public function handle(OrderPaid $event): void
    {
        $this->alertAdmin->handle(
            NotificationEvent::AdminPaymentReceived,
            [
                ...OrderNotificationContext::variables($event->order),
                'title' => $event->late ? 'Late payment to refund' : 'New paid order',
                'message' => $event->late
                    ? 'It arrived after the order had ended, so the order is not going ahead. Refund it from Orders > Payments in the admin panel.'
                    : 'The order is confirmed. Start it from New orders on the admin dashboard.',
            ],
            (int) $event->order->getKey(),
        );
    }
}
