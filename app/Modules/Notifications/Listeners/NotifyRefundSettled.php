<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\OrderNotificationContext;
use Florex\Payments\Enums\RefundStatus;
use Florex\Payments\Events\RefundSettled;

/**
 * Tells the customer a refund was issued or is delayed. Staff hear of one that
 * failed too, because only they can ask for it again.
 */
class NotifyRefundSettled
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly SendAdminAlertAction $alertAdmin,
    ) {}

    public function handle(RefundSettled $event): void
    {
        if ($event->refund->status !== RefundStatus::Failed) {
            $this->send->handle(OrderNotificationContext::forRefund(NotificationEvent::RefundProcessed, $event->refund));

            return;
        }

        $context = OrderNotificationContext::forRefund(NotificationEvent::RefundFailed, $event->refund);

        $this->alertAdmin->handle(
            NotificationEvent::AdminRefundFailed,
            $context->variables,
            $context->orderId,
            $context->reference,
        );
        $this->send->handle($context);
    }
}
