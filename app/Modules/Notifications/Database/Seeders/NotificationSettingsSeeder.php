<?php

declare(strict_types=1);

namespace Florex\Notifications\Database\Seeders;

use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Notifications\Actions\ScheduleDeliveryReminderAction;
use Florex\Notifications\Actions\SendAdminAlertAction;
use Illuminate\Database\Seeder;

/**
 * The two settings this module reads.
 *
 * In Content's `settings` table, because that is where the admin edits
 * everything else - but seeded here, so Phase 5's rows arrive with Phase 5 and
 * Content's own seeder does not have to know about them.
 *
 * `admin_alert_emails` is seeded **empty** on purpose. A placeholder address
 * would send real confirmation-queue alerts to somewhere nobody reads, which is
 * worse than sending none: the queue would look attended when it is not. The
 * admin fills it in on install.
 */
class NotificationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        // Only missing rows are added: a re-run never undoes the owner's edits.
        foreach ($this->settings() as [$key, $value, $type]) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'notifications', 'type' => $type],
            );
        }

        // The settings map is cached whole, so a re-run must clear it.
        app(SettingsRepository::class)->forget();
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: SettingType}>
     */
    private function settings(): array
    {
        return [
            // IST, 24-hour. 18:00 the day before is late enough that the
            // customer is not at work and early enough to still act on it.
            [ScheduleDeliveryReminderAction::HOUR_SETTING, '18', SettingType::Integer],

            // Comma-separated. Empty means no operations alerts are sent.
            [SendAdminAlertAction::RECIPIENTS_SETTING, '', SettingType::String],
        ];
    }
}
