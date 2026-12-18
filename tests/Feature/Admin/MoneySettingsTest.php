<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Money settings are typed and read in rupees and stored as integer paise; a
 * spreadsheet carries the stored paise both ways.
 */
class MoneySettingsTest extends AdminTestCase
{
    private const string KEY = 'orders.minimum_order_paise';

    /**
     * Every money setting sits in a group the admin no longer shows
     * (SettingLabels::HIDDEN), so the rupee handling is proved on a shown one.
     */
    private const string GROUP = 'catalog';

    protected function setUp(): void
    {
        parent::setUp();

        Setting::query()->updateOrCreate(['key' => self::KEY], ['value' => '50050', 'group' => self::GROUP, 'type' => 'integer']);
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');
    }

    /**
     * @return array<string, array{0: string, 1: string|null}>
     */
    public static function amounts(): array
    {
        return ['whole' => ['500', '50000'], 'with paise' => ['499.55', '49955'], 'one decimal' => ['0.1', '10'],
            'largest' => ['9999999.99', '999999999'], 'zero' => ['0', '0'], 'blank' => ['', null]];
    }

    #[DataProvider('amounts')]
    public function test_rupees_typed_are_stored_as_paise(string $typed, ?string $stored): void
    {
        $this->patch(route('admin.content.settings.update', self::GROUP), ['settings' => ['orders__minimum_order_paise' => $typed]])
            ->assertSessionHasNoErrors();

        $this->assertSame($stored, Setting::query()->where('key', self::KEY)->value('value'));
    }

    public function test_the_form_shows_rupees_and_saving_it_unchanged_changes_nothing(): void
    {
        $this->get(route('admin.content.settings.edit', self::GROUP))->assertOk()
            ->assertSee('value="500.50"', false)->assertDontSee('50050')->assertDontSee('in paise');

        $this->patch(route('admin.content.settings.update', self::GROUP), ['settings' => ['orders__minimum_order_paise' => '500.50']]);
        $this->assertSame('50050', Setting::query()->where('key', self::KEY)->value('value'));
    }

    public function test_a_wrong_amount_is_explained_and_kept_as_typed(): void
    {
        foreach (['12.345', '-5', '1e3', '10000000', 'abc'] as $typed) {
            $this->from(route('admin.content.settings.edit', self::GROUP))
                ->patch(route('admin.content.settings.update', self::GROUP), ['settings' => ['orders__minimum_order_paise' => $typed]])
                ->assertSessionHasErrors(['settings.orders__minimum_order_paise' => 'Enter an amount in rupees, such as 500 or 499.50.']);
            $this->get(route('admin.content.settings.edit', self::GROUP))->assertSee('value="'.$typed.'"', false);
        }

        $this->assertSame('50050', Setting::query()->where('key', self::KEY)->value('value'));
    }

    public function test_an_exported_row_imports_back_to_the_same_paise(): void
    {
        $setting = Setting::query()->where('key', self::KEY)->sole();
        $row = (new \ReflectionMethod(SettingsTable::class, 'exportRow'))->invoke(new SettingsTable, $setting);
        $this->assertSame('50050', $row[3]);

        $setting->update(['value' => '0']);
        $csv = implode(',', SettingsTable::HEADINGS)."\n".implode(',', $row)."\n";
        $this->post(route('admin.content.settings.import'), ['file' => UploadedFile::fake()->createWithContent('settings.csv', $csv)])
            ->assertSessionHasNoErrors();

        $this->assertSame(50050, app(SettingsRepository::class)->integer(self::KEY));
    }
}
