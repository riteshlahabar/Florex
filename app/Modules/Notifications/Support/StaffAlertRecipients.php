<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Content\Repositories\SettingsRepository;

/**
 * The staff addresses typed in Settings > Alerts and reminders. No configured
 * address means no alert, and that is a configuration gap rather than an error.
 */
class StaffAlertRecipients
{
    public const SETTING = 'notifications.admin_alert_emails';

    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * @return array<int, string>
     */
    public function emails(): array
    {
        $emails = array_filter(
            array_map('trim', explode(',', (string) $this->settings->get(self::SETTING, ''))),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        );

        return array_values(array_unique($emails));
    }
}
