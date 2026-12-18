<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use App\Support\Mail\RuntimeMailConfig;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Database\Seeder;

/**
 * The mailbox FLOREX sends from, as admin-editable rows.
 *
 * Seeded **empty**, with the mailer on `log`. A fresh install therefore sends
 * nothing anywhere: the alternative - shipping a placeholder SMTP host - means
 * a sign-in code that silently fails against a server nobody owns, which looks
 * exactly like a broken login. The owner fills these in on install and proves
 * them with the test email on the same screen.
 *
 * The password row is a `password` setting, so it is encrypted in the column
 * and never rendered back into the form or an export.
 */
class MailSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Only missing rows are added: a re-run never undoes the owner's edits.
        foreach ($this->settings() as [$key, $value, $type]) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => RuntimeMailConfig::GROUP, 'type' => $type],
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
            [RuntimeMailConfig::MAILER, 'log', SettingType::Select],
            [RuntimeMailConfig::HOST, null, SettingType::String],
            [RuntimeMailConfig::PORT, '587', SettingType::Integer],
            [RuntimeMailConfig::ENCRYPTION, 'tls', SettingType::Select],
            [RuntimeMailConfig::USERNAME, null, SettingType::String],
            [RuntimeMailConfig::PASSWORD, null, SettingType::Password],
            [RuntimeMailConfig::FROM_ADDRESS, null, SettingType::String],
            [RuntimeMailConfig::FROM_NAME, 'FLOREX', SettingType::String],
        ];
    }
}
