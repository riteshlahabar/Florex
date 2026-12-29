<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\HasHeadingAliases;
use App\Support\Admin\Import\RowImporter;
use Florex\Content\Actions\SaveSettingsAction;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Content\Support\SettingLabels;
use Florex\Content\Support\SettingRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Setting values from a sheet, matched on key. A key that does not exist is
 * an error rather than a new row; Group and Type are read-only.
 */
final class SettingImporter implements HasHeadingAliases, RowImporter
{
    public function __construct(
        private readonly SaveSettingsAction $save,
        private readonly SettingsAdminRepository $settings,
    ) {}

    public function headings(): array
    {
        return SettingsTable::HEADINGS;
    }

    public function headingAliases(): array
    {
        return ['value_money_in_paise' => 'value'];
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'exists:settings,key'],
            'value' => ['nullable', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return ['key.required' => 'Every row needs a key.', 'key.exists' => 'That key is not a FLOREX setting.'];
    }

    public function save(array $row): void
    {
        $setting = $this->settings->visibleByKey((string) $row['key']);
        $value = $row['value'] ?? null;

        // A hidden setting is not the admin's to change, by screen or by sheet.
        if ($setting === null) {
            throw ValidationException::withMessages(['file' => "{$row['key']} is not a setting you can change here."]);
        }

        // As exported: the masked credentials, and a required setting nobody has filled in yet.
        if (trim((string) $value) === trim($setting->displayValue())) {
            return;
        }

        // The key as well: it is how the admin finds the row in their sheet.
        $name = SettingLabels::label($setting->key)." ({$setting->key})";

        /*
         | A credential is not importable: a spreadsheet is the last place a live
         | password should sit. The mask the export writes was let through above.
         */
        if ($setting->type->isSecret()) {
            throw ValidationException::withMessages([
                'file' => "{$name} is a credential - set it on the Email account settings screen, not in a sheet.",
            ]);
        }

        if (Validator::make(['value' => $value], ['value' => SettingRules::for($setting->type, $setting->key)])->fails()) {
            throw ValidationException::withMessages(['file' => "The value for {$name} must be {$setting->type->label()}."]);
        }

        $this->save->handle([(string) $row['key'] => $value]);
    }
}
