<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Content\Database\Seeders\ContentMenusSeeder;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Http\Livewire\Admin\SettingsTable;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingLabels;
use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Notifications\Database\Seeders\MailSettingsSeeder;
use Florex\Notifications\Database\Seeders\NotificationSettingsSeeder;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Support\OrderStatusLabel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Staff and customers read words, never a setting key or a stored code.
 */
class ReadableTextTest extends AdminTestCase
{
    /** @var array<int, class-string> */
    private const array SETTING_SEEDERS = [
        ContentSettingsSeeder::class, OtpSettingsSeeder::class, MailSettingsSeeder::class, NotificationSettingsSeeder::class,
    ];

    public function test_no_admin_screen_shows_a_setting_key_or_a_stored_code(): void
    {
        $this->seedSettings();
        $this->seed(ContentMenusSeeder::class);
        $this->queuedOrder();
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        $urls = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => in_array('GET', $route->methods(), true)
                && str_starts_with($route->uri(), 'admin/') && ! str_contains($route->uri(), '{'))
            ->map(fn ($route): string => '/'.$route->uri())
            ->merge(Setting::query()->distinct()->pluck('group')->map(fn (string $group): string => "/admin/content/settings/{$group}"))
            ->push('/admin/content/settings/import-export?per=100');

        $this->assertGreaterThan(30, $urls->count());

        $read = 0;

        foreach ($urls as $url) {
            $response = $this->get($url);

            if ($response->isOk()) {
                $read++;
                $this->assertSame([], $this->codesIn((string) $response->getContent()), "{$url} shows a raw code.");
            }
        }

        $this->assertGreaterThan(30, $read);
    }

    public function test_every_seeded_setting_has_its_own_label_and_an_unknown_key_reads_as_words(): void
    {
        $this->seedSettings();

        foreach (Setting::query()->where('group', '!=', 'test')->get() as $setting) {
            $label = SettingLabels::label($setting->key);
            $this->assertStringNotContainsString('_', $label);
            $this->assertContains($setting->key, SettingLabels::keysMatching($label), "{$setting->key} has no label of its own.");
        }

        $this->assertSame('Order status text: Awaiting payment', SettingLabels::label('orders.status_label.pending_payment'));
        $this->assertSame('Order status text: On hold', SettingLabels::label('orders.status_label.on_hold'));
        $this->assertSame('New thing max', SettingLabels::label('brand.new_thing.max'));
        $this->assertSame('Gift cards', SettingLabels::group('gift_cards'));
    }

    public function test_the_settings_list_is_searched_by_label_and_shows_values_in_words(): void
    {
        $this->seedSettings();

        Livewire::actingAs($this->admin(AdminRole::SuperAdmin), 'admin')->test(SettingsTable::class)
            ->set('search', 'Low stock alert level')
            ->assertSee('Low stock alert level')
            ->assertSee('You are alerted when this many or fewer are left, and the shop shows')
            ->assertDontSee('Brand name')
            ->set('search', 'How emails are sent')
            ->assertSee('Log file (no email is sent)')
            // A hidden setting (SettingVisibility) is not in the list.
            ->set('search', 'Delivery badge text')
            ->assertDontSee('Shown on the shop page.')
            ->set('search', 'Default delivery charge')
            ->assertSee('Used for a PIN code that has no charge of its own.');
    }

    public function test_the_export_still_carries_the_key_the_import_matches_on(): void
    {
        $setting = Setting::query()->create(['key' => 'cart.expiry_days', 'value' => '30', 'group' => 'cart', 'type' => 'integer']);
        $row = (new \ReflectionMethod(SettingsTable::class, 'exportRow'))->invoke(new SettingsTable, $setting);

        $this->assertSame(['cart.expiry_days', 'cart', 'integer', '30'], $row);
        $this->assertSame('Key', SettingsTable::HEADINGS[0]);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function statuses(): array
    {
        $statuses = [];

        foreach ([...array_column(OrderStatus::cases(), 'value'), 'pending_payment', 'out_for_delivery'] as $status) {
            $statuses[$status] = [$status, OrderStatusLabel::DEFAULTS[$status]];
        }

        return [...$statuses, 'unknown' => ['on_hold', 'On hold']];
    }

    #[DataProvider('statuses')]
    public function test_a_status_without_its_setting_reads_in_words(string $status, string $words): void
    {
        // A migration adds some of these rows itself.
        Setting::query()->where('key', OrderStatusLabel::SETTING_PREFIX.$status)->delete();
        app(SettingsRepository::class)->forget();
        $this->assertSame($words, OrderStatusLabel::for($status));

        // Blanked in the panel: stored as null.
        Setting::query()->create(['key' => OrderStatusLabel::SETTING_PREFIX.$status, 'value' => null, 'group' => 'orders', 'type' => 'string']);
        app(SettingsRepository::class)->forget();
        $this->assertSame($words, OrderStatusLabel::for($status));

        $this->setSettings([OrderStatusLabel::SETTING_PREFIX.$status => 'Owner wording']);
        $this->assertSame('Owner wording', OrderStatusLabel::for($status));
    }

    public function test_seeding_again_adds_missing_settings_and_keeps_edited_ones(): void
    {
        $this->seedSettings();
        $this->setSettings(['brand.name' => 'My Shop', 'mail.host' => 'smtp.example.test', 'otp.email_subject' => 'Hello']);
        Setting::query()->where('key', 'orders.status_label.packed')->delete();
        app(SettingsRepository::class)->all();

        $this->seedSettings();

        $settings = app(SettingsRepository::class);
        $this->assertSame('My Shop', $settings->get('brand.name'));
        $this->assertSame('smtp.example.test', $settings->get('mail.host'));
        $this->assertSame('Hello', $settings->get('otp.email_subject'));
        $this->assertSame('Packed', $settings->get('orders.status_label.packed'));
    }

    public function test_a_rejected_settings_image_is_explained_without_the_field_code(): void
    {
        Setting::query()->create(['key' => 'brand.logo', 'value' => null, 'group' => 'brand', 'type' => 'image']);

        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch(route('admin.content.settings.update', 'brand'), [
                'setting_files' => ['brand__logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')],
            ])
            ->assertSessionHasErrors(['setting_files.brand__logo' => 'The image must be an image file.']);
    }

    private function seedSettings(): void
    {
        $this->seed(self::SETTING_SEEDERS);
    }

    /**
     * Codes in the text a person can see. Scripts, markup and the import card's
     * list of file columns are not that text.
     *
     * @return array<int, string>
     */
    private function codesIn(string $html): array
    {
        $text = strip_tags((string) preg_replace('#<(script|style|textarea)\b.*?</\1>#s', '', $html));
        preg_match_all('/\b[a-z]+(?:_[a-z]+)+\b/', $text, $snake);
        preg_match_all('/\b(?:'.implode('|', ['brand', 'cart', 'catalog', 'checkout', 'delivery', 'orders', 'otp', 'seo', 'shop', 'topstrip', 'notifications']).')\.[a-z_]+/', $text, $keys);

        return array_values(array_unique([...$snake[0], ...$keys[0]]));
    }
}
