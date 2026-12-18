<?php

declare(strict_types=1);

namespace Tests\Feature\Content;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Content\Actions\ResolveHomeSectionsAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Tests\Feature\DomainTestCase;

/**
 * The homepage is resolved in one place so the storefront and the Flutter home
 * screen cannot disagree about what it contains.
 */
class ResolveHomeSectionsTest extends DomainTestCase
{
    public function test_a_self_contained_section_resolves_no_items_but_is_kept(): void
    {
        $this->section(HomeSectionType::CtaStrip, ['button_label' => 'DISCOVER FLOREX']);

        $sections = app(ResolveHomeSectionsAction::class)->handle();

        $this->assertCount(1, $sections);
        $this->assertCount(0, $sections->first()->items);
        $this->assertFalse($sections->first()->isEmpty());
        $this->assertSame('DISCOVER FLOREX', $sections->first()->config['button_label']);
    }

    public function test_the_raw_config_is_passed_through_untouched(): void
    {
        $this->section(HomeSectionType::CategoryGrid, ['columns' => 6, 'category_ids' => []]);
        Category::factory()->create();

        $section = app(ResolveHomeSectionsAction::class)->handle()->first();

        $this->assertSame(6, $section->config['columns']);
    }

    public function test_a_newest_carousel_resolves_the_latest_products(): void
    {
        $this->product('Older');
        $this->product('Newer');
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'newest', 'limit' => 8]);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['Newer', 'Older'], $items->pluck('name')->all());
    }

    public function test_a_featured_carousel_resolves_only_featured_products(): void
    {
        $this->product('Plain');
        $this->product('Starred')->update(['is_featured' => true]);
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'featured']);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['Starred'], $items->pluck('name')->all());
    }

    public function test_a_manual_carousel_keeps_the_admins_order(): void
    {
        $first = $this->product('First');
        $second = $this->product('Second');
        $this->section(HomeSectionType::ProductCarousel, [
            'selection' => 'manual',
            'product_ids' => [$second->id, $first->id],
        ]);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['Second', 'First'], $items->pluck('name')->all());
    }

    public function test_an_offer_carousel_resolves_only_marked_down_products(): void
    {
        $plain = $this->product('Full Price');
        $plain->variants()->update(['mrp_paise' => null]);

        $this->product('Discounted');

        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'offer']);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['Discounted'], $items->pluck('name')->all());
    }

    public function test_a_category_carousel_resolves_that_categorys_products(): void
    {
        $category = Category::factory()->create();
        $inCategory = $this->product('In Category');
        $inCategory->update(['category_id' => $category->id]);
        $this->product('Elsewhere');

        $this->section(HomeSectionType::ProductCarousel, [
            'selection' => 'category',
            'category_id' => $category->id,
        ]);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['In Category'], $items->pluck('name')->all());
    }

    public function test_an_unknown_selection_mode_falls_back_to_featured(): void
    {
        $this->product('Starred')->update(['is_featured' => true]);
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'typo-in-admin']);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['Starred'], $items->pluck('name')->all());
    }

    public function test_the_carousel_limit_is_honoured_and_bounded(): void
    {
        foreach (range(1, 4) as $index) {
            $this->product('P'.$index);
        }
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'newest', 'limit' => 2]);

        $this->assertCount(2, app(ResolveHomeSectionsAction::class)->handle()->first()->items);
    }

    public function test_a_hero_slider_resolves_its_own_banners_in_order(): void
    {
        $slider = $this->section(HomeSectionType::HeroSlider, ['seconds_per_slide' => 5]);
        $other = $this->section(HomeSectionType::HeroSlider, ['seconds_per_slide' => 5], sortOrder: 1);
        $this->banner($slider, 'Two', 1);
        $this->banner($slider, 'One', 0);
        $this->banner($other, 'Elsewhere', 0);

        $items = app(ResolveHomeSectionsAction::class)->handle()->first()->items;

        $this->assertSame(['One', 'Two'], $items->pluck('title')->all());
    }

    public function test_a_hero_slider_with_no_banners_is_skipped(): void
    {
        $this->section(HomeSectionType::HeroSlider, ['seconds_per_slide' => 5]);

        $this->assertCount(0, app(ResolveHomeSectionsAction::class)->handle());
    }

    public function test_a_section_that_resolves_to_nothing_is_skipped(): void
    {
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'newest']);
        $this->section(HomeSectionType::CtaStrip, [], sortOrder: 1);

        $sections = app(ResolveHomeSectionsAction::class)->handle();

        $this->assertCount(1, $sections);
        $this->assertSame(HomeSectionType::CtaStrip, $sections->first()->type);
    }

    public function test_an_empty_section_can_be_kept_when_asked_for(): void
    {
        $this->section(HomeSectionType::ProductCarousel, ['selection' => 'newest']);

        $sections = app(ResolveHomeSectionsAction::class)->handle(skipEmpty: false);

        $this->assertCount(1, $sections);
        $this->assertTrue($sections->first()->isEmpty());
    }

    public function test_sections_keep_the_admins_order(): void
    {
        $last = $this->section(HomeSectionType::CtaStrip, [], sortOrder: 2);
        $first = $this->section(HomeSectionType::RichText, [], sortOrder: 0);
        $middle = $this->section(HomeSectionType::CtaStrip, [], sortOrder: 1);

        $ids = app(ResolveHomeSectionsAction::class)->handle()->pluck('id')->all();

        $this->assertSame(
            [$first->id, $middle->id, $last->id],
            $ids
        );
    }

    private function section(HomeSectionType $type, array $config, int $sortOrder = 0): HomeSection
    {
        return HomeSection::query()->create([
            'type' => $type->value,
            'title' => $type->value,
            'config' => $config,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);
    }

    private function product(string $name): Product
    {
        $product = Product::factory()->create(['name' => $name]);
        ProductVariant::factory()->create(['product_id' => $product->id]);

        return $product;
    }

    private function banner(HomeSection $section, string $title, int $order): Banner
    {
        return Banner::query()->create([
            'home_section_id' => $section->id,
            'title' => $title,
            'image' => 'uploads/banners/'.$title.'.jpg',
            'sort_order' => $order,
        ]);
    }
}
