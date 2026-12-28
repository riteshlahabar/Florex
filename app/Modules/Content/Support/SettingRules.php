<?php

declare(strict_types=1);

namespace Florex\Content\Support;

use App\Support\Rules\EmailList;
use App\Support\Rules\PublicImagePath;
use Florex\Content\Enums\SettingType;
use Illuminate\Validation\Rule;

/**
 * What a setting's value must look like, by its declared type. Shared by the
 * settings form and the settings import, so the two cannot disagree.
 *
 * A handful of keys are tighter than their type: a mail port is an integer but
 * not any integer, and an OTP that lives for a day is not an OTP. Those live in
 * KEY_RULES rather than in the form, so a value imported from a spreadsheet is
 * checked exactly as a typed one is.
 */
final class SettingRules
{
    /** A time of day, 24-hour, as HH:MM. */
    public const string TIME = '/^([01]\d|2[0-3]):[0-5]\d$/';

    /** A phone number as people write it: digits, spaces, +, - and brackets. */
    public const string PHONE = '/^\+?[0-9][0-9\s\-()]{8,18}$/';

    /**
     * Settings the shop cannot do without - the Company profile's name, how to
     * reach the shop and where it is, and the booking numbers a blank would
     * silently replace. Marked with an asterisk on the form.
     *
     * @var array<int, string>
     */
    public const array REQUIRED = [
        'brand.name',
        'contact.phone',
        'contact.email',
        'contact.address',
        'contact.city',
        'contact.district',
        'contact.state',
        'contact.pincode',
        'delivery.min_lead_days',
        'delivery.max_advance_days',
        'delivery.default_charge_paise',
        'orders.payment_window_minutes',
        'orders.cancellation_cutoff_hours',
    ];

    /**
     * Whole numbers that only make sense inside a range: lowest, highest.
     * Notice starts at 1 because nothing is delivered the same day (rule 1).
     *
     * @var array<string, array{0: int, 1: int}>
     */
    public const array RANGES = [
        'delivery.min_lead_days' => [1, 365],
        'delivery.max_advance_days' => [1, 365],
        'delivery.min_notice_hours' => [0, 720],
        'orders.payment_window_minutes' => [1, 1440],
        'orders.cancellation_cutoff_hours' => [0, 8760],
    ];

    /**
     * Per-key rules that replace the type's own.
     *
     * @var array<string, array<int, mixed>>
     */
    private const KEY_RULES = [
        'mail.host' => ['nullable', 'string', 'max:255'],
        'mail.port' => ['nullable', 'integer', 'min:1', 'max:65535'],
        'mail.from_address' => ['nullable', 'email:rfc', 'max:255'],

        'delivery.order_cutoff_time' => ['nullable', 'string', 'regex:'.self::TIME],

        'contact.pincode' => ['nullable', 'digits:6'],
        'contact.email' => ['nullable', 'email:rfc', 'max:255'],
        'contact.phone' => ['nullable', 'regex:'.self::PHONE],
        'contact.whatsapp' => ['nullable', 'regex:'.self::PHONE],

        'analytics.ga4_id' => ['nullable', 'string', 'regex:'.GoogleAnalytics::ID_PATTERN],

        'social.facebook' => ['nullable', 'url:http,https', 'max:255'],
        'social.instagram' => ['nullable', 'url:http,https', 'max:255'],
        'social.youtube' => ['nullable', 'url:http,https', 'max:255'],

        'whatsapp.service_url' => ['nullable', 'url:http,https', 'max:255'],

        // A code shorter than 4 digits is guessable; longer than 8 is a chore
        // to type off a phone screen.
        'otp.code_length' => ['nullable', 'integer', 'min:4', 'max:8'],

        // Long enough to switch apps and read the email, short enough that a
        // code read off an old screenshot is dead.
        'otp.ttl_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
        'otp.resend_seconds' => ['nullable', 'integer', 'min:15', 'max:600'],
        'otp.max_attempts' => ['nullable', 'integer', 'min:1', 'max:10'],
    ];

    /**
     * @return array<int, mixed>
     */
    public static function for(SettingType $type, ?string $key = null): array
    {
        $rules = self::typeOrKeyRules($type, $key);

        return $key !== null && self::isRequired($key)
            ? ['required', ...array_values(array_filter($rules, fn (mixed $rule): bool => $rule !== 'nullable'))]
            : $rules;
    }

    public static function isRequired(string $key): bool
    {
        return in_array($key, self::REQUIRED, true);
    }

    /**
     * @return array<int, mixed>
     */
    private static function typeOrKeyRules(SettingType $type, ?string $key): array
    {
        if ($key !== null && isset(self::KEY_RULES[$key])) {
            return self::KEY_RULES[$key];
        }

        if ($key !== null && isset(self::RANGES[$key])) {
            return ['nullable', 'integer', 'between:'.implode(',', self::RANGES[$key])];
        }

        if ($key === 'notifications.admin_alert_emails') {
            return ['nullable', 'string', 'max:1000', new EmailList];
        }

        return match ($type) {
            SettingType::String => ['nullable', 'string', 'max:255'],
            SettingType::Text => ['nullable', 'string', 'max:10000'],
            SettingType::Boolean => ['nullable', 'boolean'],
            SettingType::Integer => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            SettingType::Image => ['nullable', new PublicImagePath],
            SettingType::Json => ['nullable', 'json'],
            SettingType::Password => ['nullable', 'string', 'max:255'],
            SettingType::Select => ['nullable', 'string', Rule::in(SettingOptions::values((string) $key))],
        };
    }

    /**
     * An amount of money: stored as integer paise, typed and read in rupees on
     * the settings form. A sheet carries the stored paise, as its key says.
     */
    public static function isMoney(SettingType $type, string $key): bool
    {
        return $type === SettingType::Integer && str_ends_with($key, '_paise');
    }

    /**
     * A submitted value as it is stored: booleans as '1'/'0', blanks as null,
     * secrets encrypted.
     *
     * A secret is encrypted with the application key, so a database dump or a
     * stray export does not hand over the mailbox the sign-in codes are sent
     * from. Reading it back goes through SettingsRepository::secret().
     */
    public static function normalise(SettingType $type, mixed $value): ?string
    {
        if ($type === SettingType::Boolean) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        $value = is_string($value) ? trim($value) : $value;

        if ($value === null || $value === '') {
            return null;
        }

        if ($type->isSecret()) {
            return SettingSecret::encrypt((string) $value);
        }

        return (string) $value;
    }
}
