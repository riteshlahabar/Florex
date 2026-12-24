<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Notifications\Support\WhatsAppConfig;
use Illuminate\Database\Seeder;

/**
 * Where the WhatsApp service is, seeded empty: the owner fills it in once their
 * copy of the service is running, then scans the QR code on the same screen.
 */
class WhatsAppSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Only missing rows are added: a re-run never undoes the owner's edits.
        foreach ([
            [WhatsAppConfig::SERVICE_URL, SettingType::String],
            [WhatsAppConfig::API_KEY, SettingType::Password],
        ] as [$key, $type]) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => null, 'group' => WhatsAppConfig::GROUP, 'type' => $type],
            );
        }

        app(SettingsRepository::class)->forget();
    }
}
