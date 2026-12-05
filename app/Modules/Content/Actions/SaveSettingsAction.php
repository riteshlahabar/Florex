<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingRules;
use Illuminate\Support\Facades\DB;

/**
 * Saves setting values by key.
 *
 * Only keys that already exist are written - a key is a contract with the
 * code that reads it, so a typo'd key in a form or a sheet must not create a
 * row nothing will ever read. Settings are read on every page, from one
 * cached array, which is cleared once after the whole batch.
 */
class SaveSettingsAction
{
    public function __construct(
        private readonly SettingsAdminRepository $settings,
        private readonly SettingsRepository $cached,
    ) {}

    /**
     * @param  array<string, mixed>  $values  key => submitted value
     * @return int how many settings changed
     */
    public function handle(array $values): int
    {
        $changed = 0;

        DB::transaction(function () use ($values, &$changed): void {
            foreach ($this->settings->byKeys(array_keys($values)) as $key => $setting) {
                $value = SettingRules::normalise($setting->type, $values[$key]);

                if ($setting->value !== $value) {
                    $this->settings->updateValue($setting, $value);
                    $changed++;
                }
            }
        });

        $this->cached->forget();

        return $changed;
    }
}
