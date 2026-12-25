<?php

declare(strict_types=1);

namespace Florex\Content\Actions;

use App\Support\Images\ImageStore;
use Florex\Admin\Actions\RecordAuditAction;
use Florex\Admin\Data\AuditEntry;
use Florex\Admin\Enums\AuditType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingDisplay;
use Florex\Content\Support\SettingLabels;
use Florex\Content\Support\SettingRules;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Saves setting values by key.
 *
 * Only keys that already exist are written - a key is a contract with the
 * code that reads it, so a typo'd key in a form or a sheet must not create a
 * row nothing will ever read. Settings are read on every page, from one
 * cached array, which is cleared once after the whole batch.
 *
 * Every changed setting goes in the change log, a secret without its value.
 */
class SaveSettingsAction
{
    public function __construct(
        private readonly SettingsAdminRepository $settings,
        private readonly SettingsRepository $cached,
        private readonly ImageStore $images,
        private readonly RecordAuditAction $record,
    ) {}

    /**
     * @param  array<string, mixed>  $values  key => submitted value
     * @param  array<string, UploadedFile>  $imageUploads  key => new image for an image setting
     * @return int how many settings changed
     */
    public function handle(array $values, array $imageUploads = []): int
    {
        $changes = [];
        $replaced = [];

        foreach ($imageUploads as $key => $file) {
            $replaced[] = $values[$key] ?? null;
            $values[$key] = $this->images->store($file, 'settings');
        }

        DB::transaction(function () use ($values, &$changes): void {
            foreach ($this->settings->byKeys(array_keys($values)) as $key => $setting) {
                $changes[] = $setting->type->isSecret()
                    ? $this->saveSecret($setting, $values[$key])
                    : $this->savePlain($setting, $values[$key]);
            }

            $changes = array_values(array_filter($changes));
            $this->record->handle($changes);
        });

        $this->cached->forget();

        foreach ($replaced as $path) {
            $this->images->deleteIfUnused($path);
        }

        return count($changes);
    }

    /**
     * @return AuditEntry|null null when it was not changed
     */
    private function savePlain(Setting $setting, mixed $submitted): ?AuditEntry
    {
        $value = SettingRules::normalise($setting->type, $submitted);

        if ($setting->value === $value) {
            return null;
        }

        $before = SettingDisplay::value($setting);
        $this->settings->updateValue($setting, $value);

        return AuditEntry::change(...$this->subject($setting), old: $before, new: SettingDisplay::value($setting));
    }

    /**
     * A secret is never rendered back into the form, so the field arrives empty
     * on every save. Treating that as "clear it" would wipe the SMTP password
     * the moment an admin corrected the mail host - blank means "leave it".
     *
     * The comparison is on the plaintext because encryption is randomised: the
     * same password re-encrypts to a different string each time, so comparing
     * the stored ciphertext would report a change on every save.
     *
     * @return AuditEntry|null null when it was not changed
     */
    private function saveSecret(Setting $setting, mixed $submitted): ?AuditEntry
    {
        $plain = is_string($submitted) ? trim($submitted) : '';

        if ($plain === '' || $this->cached->secret($setting->key) === $plain) {
            return null;
        }

        $this->settings->updateValue($setting, SettingRules::normalise($setting->type, $plain));

        return AuditEntry::secret(...$this->subject($setting));
    }

    /**
     * @return array{type: AuditType, recordId: int, record: string, field: string}
     */
    private function subject(Setting $setting): array
    {
        return [
            'type' => AuditType::Setting,
            'recordId' => $setting->id,
            'record' => SettingLabels::group($setting->group),
            'field' => SettingLabels::label($setting->key),
        ];
    }
}
