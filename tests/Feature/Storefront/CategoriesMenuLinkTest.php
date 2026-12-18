<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\Menu;
use Florex\Content\Repositories\MenuRepository;
use Illuminate\Database\Migrations\Migration;

/**
 * The header and footer "Categories" links go to /categories, and on a page
 * only the link for that page is highlighted.
 */
class CategoriesMenuLinkTest extends StorefrontTestCase
{
    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->menu = Menu::query()->create(['location' => MenuLocation::Header->value, 'name' => 'Header navigation']);
    }

    public function test_the_data_fix_moves_only_categories_links_still_on_shop(): void
    {
        $wrong = $this->menu->items()->create(['label' => 'Categories', 'url' => '/shop', 'sort_order' => 1, 'is_active' => true]);
        $shop = $this->menu->items()->create(['label' => 'Shop Flowers', 'url' => '/shop', 'sort_order' => 0, 'is_active' => true]);
        $edited = $this->menu->items()->create(['label' => 'Categories', 'url' => '/offers', 'sort_order' => 2, 'is_active' => true]);

        /** @var Migration $migration */
        $migration = require base_path('app/Modules/Content/Database/Migrations/2026_12_18_190000_point_categories_menu_links_at_categories.php');
        $migration->up();

        $this->assertSame('/categories', $wrong->refresh()->url);
        $this->assertSame('/shop', $shop->refresh()->url);
        $this->assertSame('/offers', $edited->refresh()->url);
    }

    public function test_only_the_matching_link_is_active(): void
    {
        $this->menu->items()->create(['label' => 'Shop Flowers', 'url' => '/shop', 'sort_order' => 0, 'is_active' => true]);
        $this->menu->items()->create(['label' => 'Categories', 'url' => '/categories', 'sort_order' => 1, 'is_active' => true]);
        app(MenuRepository::class)->forget();

        $this->assertSame(['Shop Flowers'], $this->activeLinks($this->get('/shop?page=1')->getContent()));
        $this->assertSame(['Categories'], $this->activeLinks($this->get('/categories')->getContent()));
    }

    public function test_two_links_to_one_page_highlight_only_the_first(): void
    {
        $this->menu->items()->create(['label' => 'Shop Flowers', 'url' => '/shop', 'sort_order' => 0, 'is_active' => true]);
        $this->menu->items()->create(['label' => 'Categories', 'url' => '/shop', 'sort_order' => 1, 'is_active' => true]);
        app(MenuRepository::class)->forget();

        $this->assertSame(['Shop Flowers'], $this->activeLinks($this->get('/shop')->getContent()));
    }

    /**
     * @return array<int, string>
     */
    private function activeLinks(string|false $html): array
    {
        preg_match_all('#<a href="[^"]*" class="nav-link active"[^>]*>(.*?)</a>#s', (string) $html, $links);

        return array_map(fn (string $label): string => trim(strip_tags($label)), $links[1]);
    }
}
