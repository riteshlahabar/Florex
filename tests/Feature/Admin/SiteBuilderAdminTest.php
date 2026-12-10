<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Product;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Enums\MenuIcon;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Enums\SettingType;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Repositories\MenuRepository;
use Florex\Content\Repositories\SettingsRepository;

/**
 * Settings, the homepage sections and the menus - the three things every
 * storefront page is built from, each cached, each checked through what the
 * storefront then reads.
 */
class SiteBuilderAdminTest extends AdminTestCase
{
    public function test_a_super_admin_saves_a_settings_group_and_the_shop_reads_it(): void
    {
        Setting::query()->create(['key' => 'brand.name', 'value' => 'FLOREX', 'group' => 'brand', 'type' => SettingType::String]);
        Setting::query()->create(['key' => 'topstrip.enabled', 'value' => '1', 'group' => 'brand', 'type' => SettingType::Boolean]);
        app(SettingsRepository::class)->all();

        $this->actingAs($this->admin(AdminRole::SuperAdmin), 'admin')
            ->patch(route('admin.content.settings.update', 'brand'), [
                'settings' => ['brand__name' => 'FLOREX Nashik', 'topstrip__enabled' => '0'],
            ])->assertSessionHasNoErrors();

        $this->assertSame('FLOREX Nashik', app(SettingsRepository::class)->get('brand.name'));
        $this->assertFalse(app(SettingsRepository::class)->boolean('topstrip.enabled', true));
    }

    public function test_a_setting_is_validated_by_its_type_and_other_groups_are_untouched(): void
    {
        $this->setSettings([]);
        Setting::query()->updateOrCreate(['key' => 'delivery.min_lead_days'], ['value' => '1', 'group' => 'delivery', 'type' => SettingType::Integer]);
        Setting::query()->create(['key' => 'brand.name', 'value' => 'FLOREX', 'group' => 'brand', 'type' => SettingType::String]);

        $admin = $this->admin(AdminRole::SuperAdmin);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.content.settings.update', 'delivery'), ['settings' => ['delivery__min_lead_days' => 'soon']])
            ->assertSessionHasErrors('settings.delivery__min_lead_days');

        // A key from another group posted to this group's form is ignored.
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.content.settings.update', 'delivery'), ['settings' => ['delivery__min_lead_days' => '2', 'brand__name' => 'Hacked']]);

        $this->assertSame('FLOREX', Setting::query()->where('key', 'brand.name')->value('value'));
        $this->assertSame('2', Setting::query()->where('key', 'delivery.min_lead_days')->value('value'));
    }

    public function test_settings_are_closed_to_a_manager(): void
    {
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->get(route('admin.content.settings.index'))->assertForbidden();
    }

    public function test_a_hand_picked_carousel_is_stored_in_the_keys_the_homepage_reads(): void
    {
        $rose = Product::factory()->create(['sku' => 'FLO-ROSE-001']);
        app(HomeSectionRepository::class)->activeOrdered();

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.home.store'), [
                'type' => 'product_carousel', 'title' => 'Staff picks', 'sort_order' => '3', 'is_active' => '1',
                'config' => ['selection' => 'manual', 'limit' => '40', 'product_skus' => 'flo-rose-001'],
            ])->assertSessionHasNoErrors();

        $section = app(HomeSectionRepository::class)->activeOrdered()->firstOrFail();
        $this->assertSame([$rose->id], $section->config['product_ids']);
        $this->assertSame(24, $section->config['limit'], 'The limit is clamped to what the resolver allows.');
    }

    public function test_a_section_type_cannot_be_changed_and_badges_parse(): void
    {
        $section = HomeSection::query()->create(['type' => HomeSectionType::UspBadges, 'config' => [], 'is_active' => true]);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->patch(route('admin.content.home.update', $section), ['type' => 'rich_text'])
            ->assertSessionHasErrors('type');

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->patch(route('admin.content.home.update', $section), [
                'is_active' => '1',
                'config' => ['badges' => "pin | Nashik delivery | Selected PIN codes\nrocket | Fast | Quick"],
            ])->assertSessionHasNoErrors();

        $badges = $section->refresh()->config['badges'];
        $this->assertSame(['icon' => 'pin', 'label' => 'Nashik delivery', 'text' => 'Selected PIN codes'], $badges[0]);
        $this->assertSame('flower', $badges[1]['icon'], 'An unknown icon falls back to the flower.');
    }

    public function test_a_rich_text_section_is_sanitised(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.home.store'), [
                'type' => 'rich_text', 'is_active' => '1', 'config' => ['body' => '<p>Hi</p><script>x()</script>'],
            ])->assertSessionHasNoErrors();

        $this->assertSame('<p>Hi</p>', HomeSection::query()->firstOrFail()->config['body']);
    }

    public function test_a_menu_link_saves_clears_the_cache_and_rejects_script_links(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        app(MenuRepository::class)->byLocation(MenuLocation::Header);
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')
            ->post(route('admin.content.menus.store'), ['menu_id' => $menu->id, 'label' => 'X', 'url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('url');

        $this->actingAs($editor, 'admin')
            ->post(route('admin.content.menus.store'), ['menu_id' => $menu->id, 'label' => 'Shop', 'url' => '/shop', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Shop'], app(MenuRepository::class)->byLocation(MenuLocation::Header)->pluck('label')->all());
    }

    public function test_a_menu_link_icon_is_saved_from_the_fixed_list_and_drawn_in_the_header(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $editor = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($editor, 'admin')
            ->post(route('admin.content.menus.store'), ['menu_id' => $menu->id, 'label' => 'Shop', 'url' => '/shop', 'icon' => 'rocket'])
            ->assertSessionHasErrors(['icon' => 'Choose an icon from the list.']);

        $this->actingAs($editor, 'admin')
            ->post(route('admin.content.menus.store'), ['menu_id' => $menu->id, 'label' => 'Shop', 'url' => '/shop', 'icon' => 'shop', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(MenuIcon::Shop, MenuItem::query()->sole()->icon);
        $this->get(route('home'))->assertSee('class="nav-icon"', false);
    }

    public function test_a_link_cannot_be_parented_under_another_menus_item(): void
    {
        $header = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $footer = Menu::query()->create(['location' => MenuLocation::FooterExplore->value, 'name' => 'Explore']);
        $headerItem = MenuItem::query()->create(['menu_id' => $header->id, 'label' => 'Shop', 'url' => '/shop']);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.menus.store'), [
                'menu_id' => $footer->id, 'label' => 'Roses', 'url' => '/shop', 'parent_id' => $headerItem->id,
            ])->assertSessionHasErrors('parent_id');
    }

    public function test_the_screens_render(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $item = MenuItem::query()->create(['menu_id' => $menu->id, 'label' => 'Shop', 'url' => '/shop']);
        $section = HomeSection::query()->create(['type' => HomeSectionType::ProductCarousel, 'config' => ['selection' => 'featured'], 'is_active' => true]);
        Setting::query()->create(['key' => 'brand.name', 'value' => 'FLOREX', 'group' => 'brand', 'type' => SettingType::String]);
        $admin = $this->admin(AdminRole::SuperAdmin);

        foreach ([
            route('admin.content.home.index'), route('admin.content.home.create'),
            route('admin.content.home.create', ['type' => 'hero_slider']), route('admin.content.home.edit', $section),
            route('admin.content.menus.index'), route('admin.content.menus.create'), route('admin.content.menus.edit', $item),
            route('admin.content.settings.index'), route('admin.content.settings.edit', 'brand'),
        ] as $url) {
            $this->actingAs($admin, 'admin')->get($url)->assertOk();
        }
    }
}
