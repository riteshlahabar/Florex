<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Customers\Events\CustomerRegistered;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\AccountNotificationContext;

/**
 * Tells a new customer their account waits for approval, and FLOREX that
 * somebody is waiting.
 */
class NotifyCustomerRegistered
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly SendAdminAlertAction $alertAdmin,
    ) {}

    public function handle(CustomerRegistered $event): void
    {
        $this->send->handle(AccountNotificationContext::for(NotificationEvent::AccountRegistered, $event->customer, 'registered'));

        $this->alertAdmin->handle(
            NotificationEvent::AdminCustomerPending,
            AccountNotificationContext::adminVariables($event->customer),
            reference: 'customer:'.$event->customer->getKey(),
        );
    }
}
