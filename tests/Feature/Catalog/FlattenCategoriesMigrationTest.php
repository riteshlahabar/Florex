<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Content\Models\HomeSection;
use Florex\Offers\Enums\OfferSelectionType;
use Florex\Offers\Models\Offer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\DomainTestCase;

/**
 * The migration that removed sub-categories, run against data shaped the old
 * way: down() puts `parent_id` back, the old rows are written, up() flattens.
 */
class FlattenCategoriesMigrationTest extends DomainTestCase
{
    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require base_path('app/Modules/Catalog/Database/Migrations/2026_12_18_130000_flatten_categories.php');
        $this->migration->down();
    }

    public function test_products_and_selections_move_to_the_main_category_and_sub_categories_go(): void
    {
        $roses = Category::factory()->create(['name' => 'Roses']);
        $red = $this->subCategory('Red', $roses->id);
        $dark = $this->subCategory('Dark Red', $red);
        $inRed = Product::factory()->create(['category_id' => $red]);
        $inDark = Product::factory()->create(['category_id' => $dark]);
        $offer = Offer::query()->create(['title' => 'Reds', 'slug' => 'reds', 'selection_type' => OfferSelectionType::Newest,
            'selection_config' => ['category_ids' => [$red, $roses->id, $dark]]]);
        $section = HomeSection::query()->create(['type' => 'category_grid', 'config' => ['columns' => 6, 'category_ids' => [$dark]]]);

        $this->migration->up();

        $this->assertFalse(Schema::hasColumn('categories', 'parent_id'));
        $this->assertSame([$roses->id], Category::query()->pluck('id')->all());
        $this->assertSame($roses->id, $inRed->refresh()->category_id);
        $this->assertSame($roses->id, $inDark->refresh()->category_id);
        $this->assertSame([$roses->id], $offer->refresh()->selection_config['category_ids']);
        $this->assertSame([$roses->id], $section->refresh()->config['category_ids']);
        $this->assertTrue(Schema::hasIndex('categories', 'categories_name_unique'));
    }

    public function test_a_shared_name_skips_the_unique_index(): void
    {
        Category::factory()->create(['name' => 'Roses']);
        Category::factory()->create(['name' => 'roses']);

        $this->migration->up();

        $this->assertFalse(Schema::hasColumn('categories', 'parent_id'));
        $this->assertSame(2, Category::query()->count());
        $this->assertFalse(Schema::hasIndex('categories', 'categories_name_unique'));
    }

    private function subCategory(string $name, int $parentId): int
    {
        return (int) DB::table('categories')->insertGetId([
            'name' => $name, 'slug' => str($name)->slug()->value(), 'parent_id' => $parentId,
            'sort_order' => 0, 'show_in_menu' => true, 'is_active' => true,
        ]);
    }
}
