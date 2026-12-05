<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Content\Repositories\SettingsRepository;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Data\NotificationRecipient;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationEvent;

/**
 * Raises an operations alert.
 *
 * Recipients are an admin-configured, comma-separated setting rather than a
 * role on `users`: FLOREX staff are not customers, and the panel's own accounts
 * are Phase 4's concern. One setting keeps the alert working no matter how
 * admin accounts end up modelled.
 *
 * The confirmation-queue alert is the one that matters most. Rule 5 means a
 * paid order is not a sale until a human accepts it, so an unattended queue is
 * paying customers waiting - and nothing else in the system tells anyone.
 */
class SendAdminAlertAction
{
    public const RECIPIENTS_SETTING = 'notifications.admin_alert_emails';

    public function __construct(
        private readonly SendNotificationAction $send,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @param  array<string, string>  $variables
     * @param  string|null  $reference  what the alert is about when it is not an order (see NotificationContext)
     * @return int the number of operators the alert was queued for
     */
    public function handle(NotificationEvent $event, array $variables = [], ?int $orderId = null, ?string $reference = null): int
    {
        $queued = 0;

        foreach ($this->recipients() as $email) {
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

    /**
     * No configured address means no alert, and that is a configuration gap
     * rather than an error - the order itself is unaffected.
     *
     * @return array<int, string>
     */
    private function recipients(): array
    {
        $configured = (string) $this->settings->get(self::RECIPIENTS_SETTING, '');

        $emails = array_filter(
            array_map('trim', explode(',', $configured)),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        );

        return array_values(array_unique($emails));
    }
}
