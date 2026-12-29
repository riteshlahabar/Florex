<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Models\Setting;
use Florex\Content\Support\SettingSecret;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/**
 * Settings > Import and export: the sheet goes out and comes back as it is,
 * hidden credentials and settings nobody has filled in yet included.
 */
class SettingsSheetTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentSettingsSeeder::class);
        Setting::query()->updateOrCreate(['key' => 'mail.password'], ['value' => SettingSecret::encrypt('app password'), 'group' => 'mail', 'type' => 'password']);
        Setting::query()->updateOrCreate(['key' => 'contact.city'], ['value' => null, 'group' => 'brand', 'type' => 'string']);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    public function test_an_exported_sheet_imports_back_and_changes_nothing(): void
    {
        $before = Setting::query()->orderBy('id')->pluck('value', 'key')->all();
        $csv = $this->exportedCsv();
        $this->assertStringContainsString('mail.password', $csv);
        $this->assertStringContainsString('contact.city', $csv);

        $this->import($csv)->assertSessionHasNoErrors();

        $this->assertSame($before, Setting::query()->orderBy('id')->pluck('value', 'key')->all());
    }

    public function test_a_credential_typed_into_the_sheet_is_still_refused(): void
    {
        $this->import(implode(',', SettingsTable::HEADINGS)."\nmail.password,mail,password,typed-here\n")
            ->assertSessionHasErrors('file');

        $this->assertSame('app password', SettingSecret::decrypt(Setting::query()->where('key', 'mail.password')->value('value')));
    }

    public function test_a_required_setting_cannot_be_emptied_by_a_sheet(): void
    {
        Setting::query()->where('key', 'contact.city')->update(['value' => 'Nashik']);

        $this->import(implode(',', SettingsTable::HEADINGS)."\ncontact.city,brand,string,\n")->assertSessionHasErrors('file');

        $this->assertSame('Nashik', Setting::query()->where('key', 'contact.city')->value('value'));
    }

    private function import(string $csv): TestResponse
    {
        return $this->post(route('admin.content.settings.import'), ['file' => UploadedFile::fake()->createWithContent('settings.csv', $csv)]);
    }

    private function exportedCsv(): string
    {
        $download = Livewire::test(SettingsTable::class)->call('export', 'csv')->assertFileDownloaded();

        return (string) base64_decode((string) data_get($download->effects, 'download.content'), true);
    }
}
