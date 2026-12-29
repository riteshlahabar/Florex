<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Orders\Actions\GetDeliveryAttemptNumberAction;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Events\OrderStatusAdvanced;

/**
 * Fulfilment progress.
 *
 * The customer hears that work on the order started, that it is on its way and
 * that it arrived. The steps in between (quality check, packed, delivery
 * assigned) deliberately are not told: they change nothing the customer can act on,
 * and a message per internal step trains people to ignore the ones that matter.
 *
 * Delivery also asks for a review, as a second notification rather than a line
 * appended to the delivery one - the review request has its own template, its
 * own channels and its own idempotency key, so a customer who opts out of one
 * still gets the other.
 */
class NotifyOrderStatusAdvanced
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly GetDeliveryAttemptNumberAction $attemptNumber,
    ) {}

    public function handle(OrderStatusAdvanced $event): void
    {
        $notifiable = match ($event->to) {
            OrderStatus::Processing => NotificationEvent::OrderProcessing,
            OrderStatus::Dispatched => NotificationEvent::OrderOutForDelivery,
            OrderStatus::Delivered => NotificationEvent::OrderDelivered,
            default => null,
        };

        if ($notifiable === null) {
            return;
        }

        // Out for delivery is said again when a failed delivery is tried again.
        $this->send->handle(OrderNotificationContext::for(
            $notifiable,
            $event->order,
            attempt: $event->to === OrderStatus::Dispatched ? $this->attemptNumber->handle($event->order) : 1,
        ));

        if ($event->to === OrderStatus::Delivered) {
            $this->send->handle(
                OrderNotificationContext::for(NotificationEvent::ReviewRequest, $event->order),
            );
        }
    }
}
