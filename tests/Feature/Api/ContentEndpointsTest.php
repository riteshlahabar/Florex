<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\MenuItem;
use Florex\Content\Models\Page;
use Florex\Content\Models\Setting;
use Florex\Content\Repositories\MenuRepository;
use Florex\Content\Repositories\SettingsRepository;

/**
 * The admin-editable content both clients read.
 *
 * The point of these endpoints is that nothing is hardcoded on either client,
 * so the tests check that an admin row reaches the API - and that an
 * unpublished page does not.
 */
class ContentEndpointsTest extends ApiTestCase
{
    public function test_settings_are_returned_as_a_map(): void
    {
        Setting::query()->create(['key' => 'brand.name', 'value' => 'FLOREX', 'group' => 'brand']);
        app(SettingsRepository::class)->forget();

        $response = $this->getJson($this->url('content/settings'))->assertOk();

        // Setting keys contain dots, so they are read from the decoded array
        // rather than through a dot-notation JSON path.
        $this->assertSame('FLOREX', $response->json('data')['brand.name'] ?? null);
    }

    public function test_a_menu_is_returned_with_its_children_nested(): void
    {
        $menu = Menu::query()->create(['location' => 'header', 'name' => 'Header']);

        $shop = MenuItem::query()->create([
            'menu_id' => $menu->id,
            'label' => 'Shop',
            'url' => '/shop',
            'icon' => 'shop',
            'sort_order' => 0,
            'is_active' => true,
        ]);
        MenuItem::query()->create([
            'menu_id' => $menu->id,
            'parent_id' => $shop->id,
            'label' => 'Roses',
            'url' => '/shop/roses',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        app(MenuRepository::class)->forget();

        $this->getJson($this->url('content/menus/header'))
            ->assertOk()
            ->assertJsonPath('data.0.label', 'Shop')
            ->assertJsonPath('data.0.icon', 'shop')
            ->assertJsonPath('data.0.children.0.label', 'Roses');
    }

    public function test_an_unknown_menu_location_is_a_404(): void
    {
        $this->getJson($this->url('content/menus/sidebar'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_an_unconfigured_but_valid_location_is_an_empty_list_not_an_error(): void
    {
        $this->getJson($this->url('content/menus/footer_explore'))
            ->assertOk()
            ->assertJsonPath('data', []);
    }

    public function test_a_published_page_is_served_and_an_unpublished_one_is_not(): void
    {
        Page::query()->create([
            'slug' => 'about-us',
            'title' => 'About FLOREX',
            'body' => '<p>Nashik flowers.</p>',
            'is_published' => true,
        ]);
        Page::query()->create([
            'slug' => 'draft-policy',
            'title' => 'Draft',
            'body' => '<p>Not ready.</p>',
            'is_published' => false,
        ]);

        $this->getJson($this->url('content/pages/about-us'))
            ->assertOk()
            ->assertJsonPath('data.title', 'About FLOREX')
            ->assertJsonPath('data.body', '<p>Nashik flowers.</p>');

        $this->getJson($this->url('content/pages/draft-policy'))
            ->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_faqs_are_grouped_by_category_in_order(): void
    {
        Faq::query()->create([
            'category' => 'Delivery',
            'question' => 'When do you deliver?',
            'answer' => 'On your chosen date and slot.',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->getJson($this->url('content/faqs'))
            ->assertOk()
            // A list of groups, not an object keyed by name, so the admin's
            // order survives JSON encoding.
            ->assertJsonPath('data.0.category', 'Delivery')
            ->assertJsonPath('data.0.items.0.question', 'When do you deliver?');
    }

    public function test_the_home_screen_returns_resolved_sections(): void
    {
        $product = Product::factory()->create(['name' => 'Featured Roses', 'is_featured' => true]);
        ProductVariant::factory()->for($product)->create(['price_paise' => 79500]);

        HomeSection::query()->create([
            'type' => 'product_carousel',
            'title' => 'Our favourites',
            'config' => ['selection' => 'featured', 'limit' => 8],
            'sort_order' => 0,
            'is_active' => true,
        ]);
        HomeSection::query()->create([
            'type' => 'cta_strip',
            'title' => 'Pre-book today',
            'config' => ['button_label' => 'Shop now'],
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $response = $this->withToken($this->customerWithToken()[1])->getJson($this->url('content/home'))->assertOk();

        // The carousel arrives with its products already resolved - the client
        // does not read config and fetch them itself.
        $response->assertJsonPath('data.0.type', 'product_carousel')
            ->assertJsonPath('data.0.title', 'Our favourites')
            ->assertJsonPath('data.0.items.0.name', 'Featured Roses')
            ->assertJsonPath('data.0.items.0.price.paise', 79500)
            // A self-contained type carries its content in config and resolves
            // to no rows - an empty list, never null.
            ->assertJsonPath('data.1.type', 'cta_strip')
            ->assertJsonPath('data.1.items', [])
            ->assertJsonPath('data.1.config.button_label', 'Shop now');
    }

    public function test_an_empty_carousel_is_dropped_rather_than_rendered_blank(): void
    {
        HomeSection::query()->create([
            'type' => 'product_carousel',
            'title' => 'Nothing here yet',
            'config' => ['selection' => 'featured'],
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->getJson($this->url('content/home'))
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.section_count', 0);
    }

    public function test_bootstrap_answers_the_cold_start_in_one_call(): void
    {
        Setting::query()->create(['key' => 'brand.name', 'value' => 'FLOREX', 'group' => 'brand']);
        app(SettingsRepository::class)->forget();

        $response = $this->getJson($this->url('content/bootstrap'))
            ->assertOk()
            ->assertJsonStructure(['data' => ['settings', 'menu', 'categories', 'versions']]);

        $this->assertSame('FLOREX', $response->json('data.settings')['brand.name'] ?? null);
    }

    /**
     * Both public endpoints serve an allow-list: mail credentials, admin alert
     * addresses, OTP policy and internal thresholds never leave the server.
     */
    public function test_private_settings_never_reach_the_public_api(): void
    {
        $private = [
            'mail.host' => ['smtp.example.test', 'mail'],
            'mail.username' => ['mailer', 'mail'],
            'mail.password' => ['ciphertext', 'mail'],
            'notifications.admin_alert_emails' => ['ops@florex.test', 'notifications'],
            'otp.max_attempts' => ['5', 'otp'],
            'catalog.low_stock_threshold' => ['5', 'catalog'],
            'delivery.near_full_percent' => ['80', 'delivery'],
            'internal.anything_new' => ['x', 'internal'],
        ];

        foreach ($private as $key => [$value, $group]) {
            Setting::query()->create(['key' => $key, 'value' => $value, 'group' => $group]);
        }
        Setting::query()->create(['key' => 'contact.phone', 'value' => '+91 90000 00000', 'group' => 'contact']);
        app(SettingsRepository::class)->forget();

        $settings = $this->getJson($this->url('content/settings'))->assertOk()->json('data');
        $bootstrap = $this->getJson($this->url('content/bootstrap'))->assertOk()->json('data.settings');

        foreach ([$settings, $bootstrap] as $served) {
            $this->assertSame('+91 90000 00000', $served['contact.phone'] ?? null);

            foreach (array_keys($private) as $key) {
                $this->assertArrayNotHasKey($key, $served);
            }
        }
    }
}
