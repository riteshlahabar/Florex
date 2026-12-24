<?php

declare(strict_types=1);

namespace Florex\Customers\Database\Seeders;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Customers\Support\OtpPolicy;
use Illuminate\Database\Seeder;

/**
 * The sign-in code's rules and its WhatsApp message, as settings rows.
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

        // The settings map is cached whole; without this the new rows stay unseen.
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
            [OtpPolicy::MESSAGE, OtpPolicy::DEFAULT_MESSAGE, SettingType::Text],
        ];
    }
}
