<?php

declare(strict_types=1);

namespace Florex\Customers\Database\Seeders;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Database\Seeder;

/**
 * The sign-in code's rules and its email copy, as admin-editable rows.
 *
 * The copy is a setting like every other string in FLOREX, so the owner can
 * reword the one email every customer is guaranteed to read. `{code}` and
 * `{minutes}` are filled in when it is sent - a body with neither would send a
 * customer an email they cannot act on, so the help text on the screen says so.
 */
class OtpSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Only missing rows are added: a re-run never undoes the owner's edits.
        foreach ($this->settings() as [$key, $value, $type]) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => OtpPolicy::GROUP, 'type' => $type],
            );
        }

        /*
         | The whole settings map is cached under one key, so a seed on an
         | existing install would otherwise not be seen until something else
         | cleared it - and for the mail group that means sign-in emails
         | failing against credentials the screen says are saved.
         */
        app(SettingsRepository::class)->forget();
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: SettingType}>
     */
    private function settings(): array
    {
        return [
            [OtpPolicy::CODE_LENGTH, '6', SettingType::Integer],
            [OtpPolicy::TTL_MINUTES, '10', SettingType::Integer],
            [OtpPolicy::RESEND_SECONDS, '60', SettingType::Integer],
            [OtpPolicy::MAX_ATTEMPTS, '5', SettingType::Integer],
            [OtpPolicy::EMAIL_SUBJECT, 'Your FLOREX sign-in code', SettingType::String],
            [
                OtpPolicy::EMAIL_BODY,
                "Your FLOREX sign-in code is {code}.\n\n"
                    .'It is valid for {minutes} minutes. If you did not ask to sign in, you can ignore this email.',
                SettingType::Text,
            ],
        ];
    }
}
