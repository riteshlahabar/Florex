<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Data\NavItem;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Support\AdminNavigation;
use Florex\Content\Database\Seeders\ContentMenusSeeder;
use Florex\Content\Database\Seeders\ContentSettingsSeeder;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\SettingVisibility;
use Florex\Customers\Database\Seeders\OtpSettingsSeeder;
use Florex\Notifications\Database\Seeders\MailSettingsSeeder;
use Florex\Notifications\Database\Seeders\NotificationSettingsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Settings as a sidebar sub-menu: one item per group the admin can reach,
 * Company profile holding the brand and the shop's contact details and
 * standard address, and the hidden groups unreachable while their values work.
 */
class SettingsMenuTest extends AdminTestCase
{
    private const array ADDRESS = [
        'contact__address' => 'Shop 3, Flower Market', 'contact__area' => 'Panchavati', 'contact__city' => 'Nashik',
        'contact__landmark' => 'Near Ram Kund', 'contact__district' => 'Nashik', 'contact__state' => 'Maharashtra',
        'contact__pincode' => '422003',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ContentSettingsSeeder::class);
    }

    public function test_the_sidebar_lists_the_visible_groups_under_settings(): void
    {
        $this->seed([OtpSettingsSeeder::class, MailSettingsSeeder::class, NotificationSettingsSeeder::class]);
        $labels = array_map(fn (NavItem $child): string => $child->label, $this->settingsItem()->children);

        $this->assertSame('Company profile', $labels[0]);
        $this->assertNotContains('Import and export', $labels);
        $this->assertNotContains('Product reviews', $labels);

        foreach (['Alerts and reminders', 'Delivery', 'Email account', 'Orders', 'Search engines', 'Social media', 'Stock alerts', 'Top announcement bar'] as $kept) {
            $this->assertContains($kept, $labels);
        }

        foreach (['Cart', 'Checkout', 'Shop page', 'Contact details', 'Brand', 'Error pages', 'Sign-in codes'] as $hidden) {
            $this->assertNotContains($hidden, $labels);
        }
    }

    public function test_the_sidebar_renders_cubas_submenu_with_the_open_group_highlighted(): void
    {
        $page = $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->get(route('admin.content.settings.edit', 'social'))->assertOk()
            ->assertDontSee('btn btn-outline-primary">Social media', false)
            ->assertSee('class="sidebar-submenu" style="display: block;"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('#class="active" href="'.preg_quote(route('admin.content.settings.edit', 'social'), '#').'"#', $page);
        $this->assertStringContainsString('href="'.route('admin.content.settings.edit', 'brand').'">Company profile</a>', $page);
    }

    public function test_the_settings_link_opens_the_first_group(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->get(route('admin.content.settings.index'))
            ->assertRedirect(route('admin.content.settings.edit', 'brand'));
    }

    public function test_a_hidden_group_cannot_be_reached_and_its_values_still_work(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        foreach (SettingVisibility::HIDDEN as $group) {
            $this->get("/admin/content/settings/{$group}")->assertNotFound();
            $this->patch("/admin/content/settings/{$group}", ['settings' => []])->assertNotFound();
        }

        $this->assertSame(30, app(SettingsRepository::class)->integer('cart.expiry_days'));
        $this->assertNotEmpty(app(SettingsRepository::class)->json('contact.topics'));
    }

    public function test_company_profile_shows_the_contact_details_and_standard_address_in_two_columns(): void
    {
        $html = $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->get(route('admin.content.settings.edit', 'brand'))->assertOk()
            ->assertSee('Company profile')
            ->assertSeeInOrder(['Brand name', 'Contact phone', 'Contact email', 'WhatsApp number', 'Business address',
                'Address', 'Area/Locality', 'City/Village', 'Landmark', 'District', 'State', 'PIN code'])
            ->assertDontSee('Map embed code')->assertDontSee('Delivery area text')->assertDontSee('Contact form topics')
            ->getContent();

        $this->assertMatchesRegularExpression('#class="col-md-6"[^>]*>\s*<label class="form-label" for="settings.contact__city">\s*City/Village\s*<span class="txt-danger">\*</span>#', $html);
        $this->assertDoesNotMatchRegularExpression('#for="settings.contact__landmark">\s*Landmark\s*<span#', $html);
    }

    public function test_company_profile_saves_and_the_footer_and_contact_page_show_the_address(): void
    {
        $this->seed(ContentMenusSeeder::class);

        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch(route('admin.content.settings.update', 'brand'), ['settings' => [
                'brand__name' => 'FLOREX', 'contact__phone' => '+91 98765 43210', 'contact__email' => 'hello@florex.in',
                'contact__whatsapp' => '9876543210', ...self::ADDRESS,
            ]])->assertSessionHasNoErrors();

        $this->assertSame('Near Ram Kund', Setting::query()->where('key', 'contact.landmark')->value('value'));

        $lines = 'Shop 3, Flower Market<br>Panchavati, Nashik<br>Near Ram Kund<br>Dist. Nashik, Maharashtra – 422003';
        $this->get(route('contact'))->assertOk()->assertSee($lines, false)->assertSee('hello@florex.in');
        $this->get(route('home'))->assertOk()->assertSee($lines, false)->assertSee('+91 98765 43210');
    }

    public function test_company_profile_names_each_missing_or_wrong_field(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch(route('admin.content.settings.update', 'brand'), ['settings' => [
                'brand__name' => 'FLOREX', 'contact__phone' => 'call me', 'contact__email' => 'not-an-email',
                ...self::ADDRESS, 'contact__city' => '', 'contact__pincode' => '42200',
            ]])
            ->assertSessionHasErrors([
                'settings.contact__phone' => 'Enter a valid phone number, such as 98765 43210 or +91 98765 43210.',
                'settings.contact__email' => 'Enter a valid email address.',
                'settings.contact__city' => 'City/Village is required.',
                'settings.contact__pincode' => 'A PIN code is exactly 6 digits.',
            ])
            ->assertSessionDoesntHaveErrors(['settings.contact__landmark', 'settings.contact__whatsapp']);
    }

    public function test_the_migration_moves_the_contact_details_into_company_profile(): void
    {
        $migration = require base_path('app/Modules/Content/Database/Migrations/2026_12_18_180000_merge_contact_details_into_company_profile.php');
        $migration->down();
        DB::table('settings')->where('key', 'contact.city')->update(['value' => 'Nashik']);
        DB::table('settings')->where('key', 'contact.map_embed')->update(['value' => '<iframe></iframe>']);

        $this->assertSame('contact', DB::table('settings')->where('key', 'contact.phone')->value('group'));

        $migration->up();

        foreach (['contact.phone', 'contact.email', 'contact.whatsapp', 'contact.address', 'contact.city', 'contact.pincode'] as $key) {
            $this->assertSame('brand', DB::table('settings')->where('key', $key)->value('group'), $key);
        }

        $this->assertSame('Nashik', DB::table('settings')->where('key', 'contact.city')->value('value'));
        $this->assertSame('Nashik, Maharashtra, India', DB::table('settings')->where('key', 'contact.address')->value('value'));
        $this->assertFalse(DB::table('settings')->where('key', 'contact.map_embed')->exists());
        $this->assertSame('contact', DB::table('settings')->where('key', 'contact.topics')->value('group'));
    }

    public function test_the_sheet_imports_and_exports_only_the_visible_groups(): void
    {
        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin');

        $this->get(route('admin.content.settings.sheet'))->assertOk()
            ->assertSee(route('admin.content.settings.import'), false)
            ->assertSee('Brand name')->assertDontSee('Keep a cart for (days)');

        $csv = "Key,Group,Type,Value (money in paise)\nbrand.tagline,brand,string,Fresh every day\n";
        $this->post(route('admin.content.settings.import'), ['file' => UploadedFile::fake()->createWithContent('settings.csv', $csv)])
            ->assertSessionHasNoErrors();
        $this->assertSame('Fresh every day', app(SettingsRepository::class)->get('brand.tagline'));

        $csv = "Key,Group,Type,Value (money in paise)\ncart.expiry_days,cart,integer,99\n";
        $this->post(route('admin.content.settings.import'), ['file' => UploadedFile::fake()->createWithContent('settings.csv', $csv)])
            ->assertSessionHasErrors('file');
        $this->assertNotSame('99', Setting::query()->where('key', 'cart.expiry_days')->value('value'));
    }

    public function test_settings_are_closed_without_the_ability(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');

        $this->get(route('admin.content.settings.index'))->assertForbidden();
        $this->get(route('admin.content.settings.sheet'))->assertForbidden();
        $this->get(route('admin.content.settings.edit', 'brand'))->assertForbidden();
        $this->patch(route('admin.content.settings.update', 'brand'), ['settings' => ['brand__name' => 'X']])->assertForbidden();

        $this->assertNull($this->settingsItem(AdminRole::Manager));
    }

    private function settingsItem(AdminRole $role = AdminRole::SuperAdmin): ?NavItem
    {
        foreach (app(AdminNavigation::class)->sections($this->admin($role)) as $section) {
            foreach ($section->items as $item) {
                if ($item->label === 'Settings') {
                    return $item;
                }
            }
        }

        return null;
    }
}
