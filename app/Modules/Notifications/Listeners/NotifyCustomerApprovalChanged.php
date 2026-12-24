<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Customers\Enums\ApprovalStatus;
use Florex\Customers\Events\CustomerApprovalChanged;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Florex\Notifications\Actions\SendNotificationAction;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\AccountNotificationContext;

/**
 * Tells the customer what FLOREX decided. When the customer answers a request
 * for information the account goes back to pending, and FLOREX is told instead.
 */
class NotifyCustomerApprovalChanged
{
    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly SendAdminAlertAction $alertAdmin,
    ) {}

    public function handle(CustomerApprovalChanged $event): void
    {
        $change = $event->change;
        $reference = 'approval:'.$change->getKey();

        $notification = match ($change->to_status) {
            ApprovalStatus::Approved => $change->from_status === ApprovalStatus::Suspended
                ? NotificationEvent::AccountReactivated
                : NotificationEvent::AccountApproved,
            ApprovalStatus::Rejected => NotificationEvent::AccountRejected,
            ApprovalStatus::InfoRequested => NotificationEvent::AccountInfoRequested,
            ApprovalStatus::Suspended => NotificationEvent::AccountSuspended,
            ApprovalStatus::Pending => null,
        };

        if ($notification === null) {
            $this->alertAdmin->handle(
                NotificationEvent::AdminCustomerPending,
                AccountNotificationContext::adminVariables($event->customer),
                reference: $reference,
            );

            return;
        }

        $this->send->handle(AccountNotificationContext::for($notification, $event->customer, $reference, $change->note));
    }
}
