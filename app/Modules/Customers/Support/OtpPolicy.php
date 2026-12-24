<?php

declare(strict_types=1);

namespace Florex\Customers\Support;

use Florex\Content\Repositories\SettingsRepository;

/**
 * The rules of the sign-in code, as the admin set them: how long the code is,
 * how long it lives, how often one can be asked for and how many wrong guesses
 * end it.
 *
 * Every value is clamped to a safe range on the way out. A settings row can be
 * edited straight in the database or imported from a sheet, and a three-digit
 * code or a one-day expiry must not be reachable that way - the clamp is the
 * last line, the form's own rules in SettingRules are the first.
 */
final class OtpPolicy
{
    public const string CODE_LENGTH = 'otp.code_length';

    public const string TTL_MINUTES = 'otp.ttl_minutes';

    public const string RESEND_SECONDS = 'otp.resend_seconds';

    public const string MAX_ATTEMPTS = 'otp.max_attempts';

    public const string MESSAGE = 'otp.message';

    public const string DEFAULT_MESSAGE = '{code} is your FLOREX sign-in code. It is valid for {minutes} minutes. Do not share it with anyone.';

    public const string GROUP = 'otp';

    public function __construct(private readonly SettingsRepository $settings) {}

    public function codeLength(): int
    {
        return $this->bounded(self::CODE_LENGTH, default: 6, min: 4, max: 8);
    }

    public function ttlMinutes(): int
    {
        return $this->bounded(self::TTL_MINUTES, default: 10, min: 1, max: 60);
    }

    /**
     * How long a customer waits before a new code can be sent to the same
     * number. Stops the form being used to message somebody else.
     */
    public function resendSeconds(): int
    {
        return $this->bounded(self::RESEND_SECONDS, default: 60, min: 15, max: 600);
    }

    public function maxAttempts(): int
    {
        return $this->bounded(self::MAX_ATTEMPTS, default: 5, min: 1, max: 10);
    }

    /**
     * The WhatsApp message with its placeholders filled.
     */
    public function message(string $code): string
    {
        $message = (string) $this->settings->get(self::MESSAGE);

        // A message edited down to no code would lock every customer out.
        if (! str_contains($message, '{code}')) {
            $message = self::DEFAULT_MESSAGE;
        }

        return str_replace(['{code}', '{minutes}'], [$code, (string) $this->ttlMinutes()], $message);
    }

    private function bounded(string $key, int $default, int $min, int $max): int
    {
        $value = $this->settings->integer($key, $default);

        return max($min, min($max, $value));
    }
}
