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

    public const string EMAIL_SUBJECT = 'otp.email_subject';

    public const string EMAIL_BODY = 'otp.email_body';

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
     * address. Stops the form being used to post email at somebody.
     */
    public function resendSeconds(): int
    {
        return $this->bounded(self::RESEND_SECONDS, default: 60, min: 15, max: 600);
    }

    public function maxAttempts(): int
    {
        return $this->bounded(self::MAX_ATTEMPTS, default: 5, min: 1, max: 10);
    }

    public function emailSubject(): string
    {
        $subject = (string) $this->settings->get(self::EMAIL_SUBJECT);

        return trim($subject) !== '' ? $subject : 'Your FLOREX sign-in code';
    }

    /**
     * The body with its placeholders filled. Plain text: the mail is one
     * sentence and a number, and a code is easier to read without decoration.
     */
    public function emailBody(string $code): string
    {
        $body = (string) $this->settings->get(self::EMAIL_BODY);

        if (trim($body) === '') {
            $body = "Your FLOREX sign-in code is {code}.\n\n"
                .'It is valid for {minutes} minutes. If you did not ask to sign in, you can ignore this email.';
        }

        return str_replace(
            ['{code}', '{minutes}'],
            [$code, (string) $this->ttlMinutes()],
            $body,
        );
    }

    private function bounded(string $key, int $default, int $min, int $max): int
    {
        $value = $this->settings->integer($key, $default);

        return max($min, min($max, $value));
    }
}
