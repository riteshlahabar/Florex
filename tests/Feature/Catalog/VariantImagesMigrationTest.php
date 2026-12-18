<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Models\ProductVariant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\DomainTestCase;

/**
 * The migration that gave variants several photos, run against data shaped
 * the old way: down() puts `product_variants.image` back, up() moves it.
 */
class VariantImagesMigrationTest extends DomainTestCase
{
    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require base_path('app/Modules/Catalog/Database/Migrations/2026_12_18_150000_create_product_variant_images_table.php');
        $this->migration->down();
    }

    public function test_the_old_image_becomes_the_first_photo_and_the_column_goes(): void
    {
        $with = ProductVariant::factory()->create(['sku' => 'FLO-A-001']);
        $without = ProductVariant::factory()->create(['sku' => 'FLO-B-001']);
        DB::table('product_variants')->where('id', $with->id)->update(['image' => 'uploads/variants/old.webp']);

        $this->migration->up();

        $this->assertFalse(Schema::hasColumn('product_variants', 'image'));
        $this->assertSame(['uploads/variants/old.webp'], $with->images()->pluck('path')->all());
        $this->assertSame(0, $with->images()->value('sort_order'));
        $this->assertSame(0, $without->images()->count());
    }

    public function test_down_copies_the_first_photo_back(): void
    {
        $this->migration->up();
        $variant = ProductVariant::factory()->create(['sku' => 'FLO-A-002']);
        $variant->images()->create(['path' => 'uploads/variants/second.webp', 'sort_order' => 1]);
        $variant->images()->create(['path' => 'uploads/variants/first.webp', 'sort_order' => 0]);

        $this->migration->down();

        $this->assertSame('uploads/variants/first.webp', DB::table('product_variants')->where('id', $variant->id)->value('image'));
        $this->assertFalse(Schema::hasTable('product_variant_images'));

        $this->migration->up();
    }
}
