<?php

declare(strict_types=1);

namespace Florex\Content\Support;

/**
 * The allowed values for a `select` setting, by key.
 *
 * A mailer name and an encryption mode are not free text: a typo in either
 * breaks every outgoing email, including the sign-in code a customer is waiting
 * for. The list is declared here once, so the form, the validation rules and
 * the settings import cannot disagree about what is acceptable.
 */
final class SettingOptions
{
    /**
     * value => label the admin sees.
     *
     * @var array<string, array<string, string>>
     */
    private const OPTIONS = [
        'mail.mailer' => [
            'smtp' => 'SMTP server',
            // Writes the email to storage/logs instead of sending it. The
            // install default, so a fresh install never silently mails anyone.
            'log' => 'Log file (no email is sent)',
        ],
        'mail.encryption' => [
            'tls' => 'TLS (STARTTLS, usually port 587)',
            'ssl' => 'SSL (usually port 465)',
            'none' => 'None',
        ],
    ];

    /**
     * @return array<string, string> value => label; empty when the key is not a select
     */
    public static function for(string $key): array
    {
        return self::OPTIONS[$key] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public static function values(string $key): array
    {
        return array_keys(self::for($key));
    }

    private function __construct() {}
}
