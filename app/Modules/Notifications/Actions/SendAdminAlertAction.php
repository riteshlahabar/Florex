<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;
use Florex\Notifications\Support\StaffAlertRecipients;

/**
 * Raises an operations alert.
 *
 * Recipients are an admin-configured, comma-separated setting rather than a
 * role on `users`: FLOREX staff are not customers, and the panel's own accounts
 * are Phase 4's concern. One setting keeps the alert working no matter how
 * admin accounts end up modelled.
 *
 * The new-order alert is the one that matters most. Rule 5 means a
 * paid order is not a sale until a human accepts it, so unattended new orders are
 * paying customers waiting - and nothing else in the system tells anyone.
 */
class SendAdminAlertAction
{
    public const RECIPIENTS_SETTING = StaffAlertRecipients::SETTING;

    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly StaffAlertRecipients $recipients,
    ) {}

    /**
     * @param  array<string, string>  $variables
     * @param  string|null  $reference  what the alert is about when it is not an order (see NotificationContext)
     * @return int the number of operators the alert was queued for
     */
    public function handle(NotificationEvent $event, array $variables = [], ?int $orderId = null, ?string $reference = null): int
    {
        $queued = 0;

        foreach ($this->recipients->emails() as $email) {
            $channels = $this->send->handle(new NotificationContext(
                event: $event,
                recipient: NotificationRecipient::operator($email),
                variables: $variables,
                orderId: $orderId,
                reference: $reference,
            ));

            if (in_array(NotificationChannel::Mail, $channels, true)) {
                $queued++;
            }
        }

        return $queued;
    }
}
