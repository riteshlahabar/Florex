<?php

declare(strict_types=1);

namespace Florex\Content\Http\Requests\Admin;

use App\Support\Images\ImageStore;
use App\Support\Money;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\Admin\SettingsAdminRepository;
use Florex\Content\Support\SettingLabels;
use Florex\Content\Support\SettingRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * One group of settings. Rules come from each setting's declared type - and
 * from its key, where a key is tighter than its type - and only the group's own
 * keys are accepted: posting another group's key from this form does nothing.
 *
 * Keys contain dots (`brand.name`), so the form posts them under a
 * `settings[...]` array with the dots swapped for `__`; Laravel would
 * otherwise read the dot as nesting.
 */
class SettingsRequest extends FormRequest
{
    /** Rupees as typed. Seven digits stay inside the stored paise limit. */
    private const string RUPEES = 'regex:/^\d{1,7}(\.\d{1,2})?$/';

    /** @var Collection<int, Setting>|null */
    private ?Collection $groupSettings = null;

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->groupSettings() as $setting) {
            $rules['settings.'.self::field($setting->key)] = SettingRules::isMoney($setting->type, $setting->key)
                ? [SettingRules::isRequired($setting->key) ? 'required' : 'nullable', self::RUPEES]
                : SettingRules::for($setting->type, $setting->key);
        }

        // Image settings are uploaded on the form; the path itself is not typed.
        $rules['setting_files'] = ['nullable', 'array'];
        $rules['setting_files.*'] = ImageStore::rules();

        return $rules;
    }

    /**
     * One message per kind of check, worded for the field it sits under.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // Field-named messages first: the first matching message wins.
            ...$this->fieldMessages(),
            'settings.*.regex' => 'Enter an amount in rupees, such as 500 or 499.50.',
            'settings.*.integer' => 'This must be a whole number.',
            'settings.*.min' => 'This value is too small.',
            'settings.*.max' => 'This value is too long or too large.',
            'settings.*.boolean' => 'Tick the box or leave it empty.',
            'settings.*.json' => 'This must be valid JSON - check the brackets and quotes.',
            'settings.*.string' => 'This must be text.',
            'settings.*.email' => 'Enter a valid email address.',
            'settings.*.digits' => 'A PIN code is exactly 6 digits.',
            'settings.*.url' => 'Enter a full web address, starting with https://.',
            'settings.*.in' => 'Choose one of the listed options.',
            ...ImageStore::messages('setting_files.*', 'The image'),
        ];
    }

    /**
     * Messages that name their field: a blank required setting, a number
     * outside its range, and a phone number (whose regex would otherwise read
     * as the rupees message).
     *
     * @return array<string, string>
     */
    private function fieldMessages(): array
    {
        $messages = [
            'settings.analytics__ga4_id.regex' => 'Enter the measurement ID from Google Analytics 4, such as G-ABC1234567.',
            'settings.delivery__order_cutoff_time.regex' => 'Enter a time as HH:MM, 24-hour, such as 17:00. Leave it empty for no cut-off.',
            'settings.contact__phone.regex' => 'Enter a valid phone number, such as 98765 43210 or +91 98765 43210.',
            'settings.contact__whatsapp.regex' => 'Enter a valid WhatsApp number, such as 98765 43210 or +91 98765 43210.',
        ];

        foreach ($this->groupSettings() as $setting) {
            if (SettingRules::isRequired($setting->key)) {
                $messages['settings.'.self::field($setting->key).'.required'] = SettingLabels::label($setting->key).' is required.';
            }

            if (isset(SettingRules::RANGES[$setting->key])) {
                $messages['settings.'.self::field($setting->key).'.between'] = vsprintf('Enter a whole number from %d to %d.', SettingRules::RANGES[$setting->key]);
            }
        }

        return $messages;
    }

    /**
     * @return array<string, mixed> key => value, for this group's keys only
     */
    public function settingValues(): array
    {
        $submitted = (array) $this->input('settings', []);
        $values = [];

        foreach ($this->groupSettings() as $setting) {
            // An image setting changes only through an upload (imageUploads()).
            if ($setting->type === SettingType::Image) {
                $values[$setting->key] = $setting->value;

                continue;
            }

            // An unticked boolean submits nothing, which means "off".
            $value = $submitted[self::field($setting->key)] ?? null;
            $values[$setting->key] = filled($value) && SettingRules::isMoney($setting->type, $setting->key)
                ? (string) Money::fromRupees((string) $value)->paise
                : $value;
        }

        return $values;
    }

    /**
     * Uploaded images for this group's image settings, keyed by setting key.
     *
     * @return array<string, UploadedFile>
     */
    public function imageUploads(): array
    {
        $uploads = [];

        foreach ($this->groupSettings() as $setting) {
            $file = $this->file('setting_files.'.self::field($setting->key));

            if ($setting->type === SettingType::Image && $file instanceof UploadedFile) {
                $uploads[$setting->key] = $file;
            }
        }

        return $uploads;
    }

    /**
     * @return Collection<int, Setting>
     */
    private function groupSettings(): Collection
    {
        return $this->groupSettings ??= app(SettingsAdminRepository::class)->forGroup((string) $this->route('group'));
    }
}
