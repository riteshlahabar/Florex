<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Florex\Content\Actions\GetFaqsAction;
use Florex\Content\Actions\GetHomeSectionsAction;
use Florex\Content\Actions\GetMenuAction;
use Florex\Content\Actions\GetPageAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Banner;
use Florex\Content\Models\Faq;
use Florex\Content\Models\HomeSection;
use Florex\Content\Models\Menu;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\BannerRepository;
use Florex\Content\Repositories\MenuRepository;
use Tests\Feature\DomainTestCase;

/**
 * The dynamic chrome every storefront page and the Flutter home screen render.
 * Nothing here is hardcoded copy - it is all admin-editable rows.
 */
class ContentReadsTest extends DomainTestCase
{
    public function test_home_sections_come_back_in_the_admins_order(): void
    {
        $this->homeSection(HomeSectionType::CtaStrip, sortOrder: 2);
        $this->homeSection(HomeSectionType::HeroSlider, sortOrder: 0);
        $this->homeSection(HomeSectionType::CategoryGrid, sortOrder: 1);

        $types = app(GetHomeSectionsAction::class)->handle()->pluck('type')->all();

        $this->assertSame(
            [HomeSectionType::HeroSlider, HomeSectionType::CategoryGrid, HomeSectionType::CtaStrip],
            $types
        );
    }

    public function test_a_disabled_home_section_is_not_rendered(): void
    {
        $this->homeSection(HomeSectionType::HeroSlider);
        $this->homeSection(HomeSectionType::Testimonials, isActive: false);

        $this->assertCount(1, app(GetHomeSectionsAction::class)->handle());
    }

    public function test_a_menu_returns_its_active_top_level_items_in_order(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);

        $menu->items()->createMany([
            ['label' => 'Shop', 'url' => '/shop', 'sort_order' => 1, 'is_active' => true],
            ['label' => 'Home', 'url' => '/', 'sort_order' => 0, 'is_active' => true],
            ['label' => 'Hidden', 'url' => '/hidden', 'sort_order' => 2, 'is_active' => false],
        ]);

        $labels = app(GetMenuAction::class)->handle(MenuLocation::Header)->pluck('label')->all();

        $this->assertSame(['Home', 'Shop'], $labels);
    }

    public function test_a_menu_item_carries_its_active_children(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $parent = $menu->items()->create(['label' => 'Shop', 'url' => '/shop', 'is_active' => true]);

        $menu->items()->createMany([
            ['parent_id' => $parent->id, 'label' => 'Roses', 'url' => '/c/roses', 'sort_order' => 0, 'is_active' => true],
            ['parent_id' => $parent->id, 'label' => 'Gone', 'url' => '/c/gone', 'sort_order' => 1, 'is_active' => false],
        ]);

        $items = app(GetMenuAction::class)->handle(MenuLocation::Header);

        $this->assertCount(1, $items);
        $this->assertSame(['Roses'], $items->first()->children->pluck('label')->all());
    }

    public function test_an_unknown_menu_location_returns_empty_rather_than_failing(): void
    {
        $this->assertCount(0, app(GetMenuAction::class)->handle(MenuLocation::FooterService));
    }

    public function test_a_saved_menu_is_reread_after_the_cache_is_forgotten(): void
    {
        $menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header']);
        $menu->items()->create(['label' => 'Shop', 'url' => '/shop', 'is_active' => true]);

        $this->assertCount(1, app(GetMenuAction::class)->handle(MenuLocation::Header));

        $menu->items()->create(['label' => 'Offers', 'url' => '/offers', 'is_active' => true]);

        // Still the cached copy until the admin save invalidates it.
        $this->assertCount(1, app(GetMenuAction::class)->handle(MenuLocation::Header));

        app(MenuRepository::class)->forget(MenuLocation::Header);

        $this->assertCount(2, app(GetMenuAction::class)->handle(MenuLocation::Header));
    }

    public function test_a_published_page_is_found_by_slug(): void
    {
        Page::query()->create([
            'slug' => 'about',
            'title' => 'About FLOREX',
            'body' => 'Every Flower. Every Market. One Platform.',
            'is_published' => true,
        ]);

        $page = app(GetPageAction::class)->handle('about');

        $this->assertNotNull($page);
        $this->assertSame('About FLOREX', $page->title);
    }

    public function test_an_unpublished_page_is_not_found(): void
    {
        Page::query()->create([
            'slug' => 'draft',
            'title' => 'Draft',
            'body' => 'Not ready.',
            'is_published' => false,
        ]);

        $this->assertNull(app(GetPageAction::class)->handle('draft'));
    }

    public function test_an_unknown_slug_returns_null_rather_than_throwing(): void
    {
        $this->assertNull(app(GetPageAction::class)->handle('no-such-page'));
    }

    public function test_faqs_are_grouped_by_category(): void
    {
        $faqs = [
            ['category' => 'Delivery', 'question' => 'When?', 'answer' => 'Pre-booked.', 'sort_order' => 0, 'is_active' => true],
            ['category' => 'Delivery', 'question' => 'Where?', 'answer' => 'Nashik.', 'sort_order' => 1, 'is_active' => true],
            ['category' => 'Payment', 'question' => 'COD?', 'answer' => 'Prepaid only.', 'sort_order' => 0, 'is_active' => true],
            ['category' => 'Payment', 'question' => 'Hidden?', 'answer' => 'No.', 'sort_order' => 1, 'is_active' => false],
        ];

        foreach ($faqs as $faq) {
            Faq::query()->create($faq);
        }

        $grouped = app(GetFaqsAction::class)->handle();

        $this->assertSame(['Delivery', 'Payment'], $grouped->keys()->all());
        $this->assertCount(2, $grouped['Delivery']);
        $this->assertCount(1, $grouped['Payment']);
        $this->assertSame('When?', $grouped['Delivery']->first()->question);
    }

    public function test_an_unscheduled_banner_is_always_live(): void
    {
        $this->banner('Always on');

        $this->assertCount(1, app(BannerRepository::class)->activeForSlider());
    }

    public function test_a_banner_scheduled_for_later_is_not_live_yet(): void
    {
        $this->banner('Later', startsAt: now()->addDay());

        $this->assertCount(0, app(BannerRepository::class)->activeForSlider());
    }

    public function test_a_banner_whose_window_has_closed_is_not_live(): void
    {
        $this->banner('Done', startsAt: now()->subWeek(), endsAt: now()->subDay());

        $this->assertCount(0, app(BannerRepository::class)->activeForSlider());
    }

    public function test_a_banner_inside_its_window_is_live(): void
    {
        $this->banner('Running', startsAt: now()->subDay(), endsAt: now()->addDay());

        $this->assertSame(['Running'], app(BannerRepository::class)->activeForSlider()->pluck('title')->all());
    }

    public function test_a_disabled_banner_is_never_live(): void
    {
        $this->banner('Off', isActive: false);

        $this->assertCount(0, app(BannerRepository::class)->activeForSlider());
    }

    private function homeSection(
        HomeSectionType $type,
        int $sortOrder = 0,
        bool $isActive = true,
    ): HomeSection {
        return HomeSection::query()->create([
            'type' => $type->value,
            'title' => $type->value,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ]);
    }

    private function banner(
        string $title,
        mixed $startsAt = null,
        mixed $endsAt = null,
        bool $isActive = true,
    ): Banner {
        return Banner::query()->create([
            'title' => $title,
            'image' => 'banners/'.$title.'.jpg',
            'sort_order' => 0,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'is_active' => $isActive,
        ]);
    }
}
