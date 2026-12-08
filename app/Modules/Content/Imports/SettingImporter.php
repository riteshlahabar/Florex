<?php

declare(strict_types=1);

namespace Florex\Content\Imports;

use App\Support\Admin\Import\RowImporter;
use Florex\Content\Actions\SaveSettingsAction;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Content\Support\SettingRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Setting values from a sheet, matched on key. A key that does not exist is
 * an error rather than a new row; Group and Type are read-only.
 */
final class SettingImporter implements RowImporter
{
    public function __construct(
        private readonly SaveSettingsAction $save,
        private readonly SettingsAdminRepository $settings,
    ) {}

    public function headings(): array
    {
        return SettingsTable::HEADINGS;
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
        $setting = $this->settings->byKeys([(string) $row['key']])->first();
        $value = $row['value'] ?? null;

        if ($setting === null) {
            return;
        }

        /*
         | A credential is not importable. The export masks it, so a round-trip
         | would otherwise overwrite the real SMTP password with the mask - and
         | a spreadsheet is the last place a live password should sit anyway.
         */
        if ($setting->type->isSecret()) {
            throw ValidationException::withMessages([
                'file' => "{$setting->key} is a credential - set it on the Mail settings screen, not in a sheet.",
            ]);
        }

        if (Validator::make(['value' => $value], ['value' => SettingRules::for($setting->type, $setting->key)])->fails()) {
            throw ValidationException::withMessages(['file' => "The value for {$setting->key} is not a valid {$setting->type->value}."]);
        }

        $this->save->handle([(string) $row['key'] => $value]);
    }
}
