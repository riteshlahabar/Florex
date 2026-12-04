<?php

declare(strict_types=1);

namespace Tests\Feature;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Repositories\CategoryRepository;
use Florex\Catalog\Repositories\ColourRepository;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\FaqRepository;
use Florex\Content\Repositories\HomeSectionRepository;
use Florex\Content\Repositories\MenuRepository;
use Florex\Content\Repositories\PageRepository;
use Florex\Content\Repositories\SettingsRepository;
use Florex\Delivery\Models\ServicePincode;
use Florex\Delivery\Repositories\PincodeRepository;
use Florex\Delivery\Repositories\SlotRepository;

/**
 * Every cached repository read, exercised TWICE through a cache store that
 * really serializes, with Laravel's `serializable_classes => false` in force.
 *
 * This is the regression guard for a production bug that the rest of the suite
 * structurally could not see: caching Eloquent models works on the write, then
 * comes back as __PHP_Incomplete_Class on the read, so a page was 200 on a cold
 * cache and 500 on the second request. The suite's default `array` store holds
 * values by reference and never serializes, so nothing failed.
 *
 * A new cached read belongs in here as well as in its own test.
 */
class CachedReadsSurviveTheCacheTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withSerializingCache();
    }

    public function test_colours_survive_a_second_read(): void
    {
        Colour::query()->create(['name' => 'Red', 'slug' => 'red', 'hex' => '#f00', 'is_active' => true]);
        $repository = app(ColourRepository::class);

        $this->assertCount(1, $repository->active());
        $this->assertSame('Red', app(ColourRepository::class)->active()->first()->name);
    }

    public function test_the_category_menu_tree_survives_a_second_read(): void
    {
        $parent = Category::factory()->create(['name' => 'Bouquets']);
        Category::factory()->create(['name' => 'Roses', 'parent_id' => $parent->id]);

        $first = app(CategoryRepository::class)->menuTree();
        $this->assertCount(1, $first);

        $second = app(CategoryRepository::class)->menuTree();

        $this->assertCount(1, $second);
        $this->assertSame('Bouquets', $second->first()->name);
        $this->assertSame(['Roses'], $second->first()->children->pluck('name')->all());
    }

    public function test_home_sections_survive_a_second_read(): void
    {
        HomeSection::query()->create([
            'type' => HomeSectionType::CtaStrip->value,
            'title' => 'CTA',
            'config' => ['button_label' => 'DISCOVER FLOREX'],
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->assertCount(1, app(HomeSectionRepository::class)->activeOrdered());

        $section = app(HomeSectionRepository::class)->activeOrdered()->first();

        // The json cast must still apply after a cache round trip.
        $this->assertSame(HomeSectionType::CtaStrip, $section->type);
        $this->assertSame('DISCOVER FLOREX', $section->config['button_label']);
    }

    public function test_a_menu_survives_a_second_read_with_its_children(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $parent = $menu->items()->create(['label' => 'Shop', 'url' => '/shop', 'is_active' => true]);
        $menu->items()->create([
            'parent_id' => $parent->id,
            'label' => 'Roses',
            'url' => '/c/roses',
            'is_active' => true,
        ]);

        $this->assertCount(1, app(MenuRepository::class)->byLocation(MenuLocation::Header));

        $items = app(MenuRepository::class)->byLocation(MenuLocation::Header);

        $this->assertSame('Shop', $items->first()->label);
        $this->assertSame(['Roses'], $items->first()->children->pluck('label')->all());
    }

    public function test_a_page_survives_a_second_read(): void
    {
        Page::query()->create([
            'slug' => 'about',
            'title' => 'About FLOREX',
            'body' => 'Every Flower. Every Market. One Platform.',
            'is_published' => true,
        ]);

        $this->assertNotNull(app(PageRepository::class)->findBySlug('about'));
        $this->assertSame('About FLOREX', app(PageRepository::class)->findBySlug('about')->title);
    }

    public function test_a_missing_page_stays_null_on_a_second_read(): void
    {
        $this->assertNull(app(PageRepository::class)->findBySlug('no-such-page'));
        $this->assertNull(app(PageRepository::class)->findBySlug('no-such-page'));
    }

    public function test_faqs_survive_a_second_read_and_stay_grouped(): void
    {
        Faq::query()->create([
            'category' => 'Delivery',
            'question' => 'When?',
            'answer' => 'Pre-booked.',
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $this->assertCount(1, app(FaqRepository::class)->groupedActive());

        $grouped = app(FaqRepository::class)->groupedActive();

        $this->assertSame(['Delivery'], $grouped->keys()->all());
        $this->assertSame('When?', $grouped['Delivery']->first()->question);
    }

    public function test_delivery_slots_survive_a_second_read(): void
    {
        $this->slot(capacity: 7);

        $this->assertCount(1, app(SlotRepository::class)->active());

        $slot = app(SlotRepository::class)->active()->first();

        // The integer cast must still apply, because capacity decides rule 4.
        $this->assertSame(7, $slot->capacity);
        $this->assertTrue($slot->is_active);
    }

    public function test_serviceable_pincodes_survive_a_second_read(): void
    {
        ServicePincode::factory()->create(['pincode' => '422001', 'delivery_charge_paise' => 7500]);

        $this->assertCount(1, app(PincodeRepository::class)->active());

        $pincode = app(PincodeRepository::class)->active()->first();

        // MoneyCast must still apply after a cache round trip.
        $this->assertSame(7500, $pincode->delivery_charge_paise->paise);
    }

    public function test_the_settings_map_survives_a_second_read(): void
    {
        $this->setSettings(['delivery.min_lead_days' => '2']);

        $this->assertSame(2, app(SettingsRepository::class)->integer('delivery.min_lead_days'));
        $this->assertSame(2, app(SettingsRepository::class)->integer('delivery.min_lead_days'));
    }

    public function test_an_invalidated_key_is_refetched_rather_than_returning_stale_rows(): void
    {
        Colour::query()->create(['name' => 'Red', 'slug' => 'red', 'hex' => '#f00', 'is_active' => true]);

        $this->assertCount(1, app(ColourRepository::class)->active());

        Colour::query()->create(['name' => 'Pink', 'slug' => 'pink', 'hex' => '#fbb', 'is_active' => true]);
        app(ColourRepository::class)->forget();

        $this->assertCount(2, app(ColourRepository::class)->active());
    }
}
