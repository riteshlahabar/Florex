<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * The product endpoint's variants carry `images` (all photos, in order) and
 * still `image` (the first, for older app versions), without a query per
 * variant.
 */
class VariantImagesApiTest extends ApiTestCase
{
    public function test_images_are_in_order_and_image_is_the_first(): void
    {
        $product = Product::factory()->create(['slug' => 'rose-box']);
        $variant = ProductVariant::factory()->for($product)->create(['sort_order' => 0]);
        $variant->images()->create(['path' => 'uploads/variants/b.webp', 'sort_order' => 1]);
        $variant->images()->create(['path' => 'uploads/variants/a.webp', 'sort_order' => 0]);
        ProductVariant::factory()->for($product)->create(['sku' => 'FLO-PLAIN-001', 'is_default' => false, 'sort_order' => 1]);

        $this->getJson($this->url('products/rose-box'))
            ->assertOk()
            ->assertJsonPath('data.product.variants.0.image', asset('uploads/variants/a.webp'))
            ->assertJsonPath('data.product.variants.0.images', [asset('uploads/variants/a.webp'), asset('uploads/variants/b.webp')])
            ->assertJsonPath('data.product.variants.1.image', null)
            ->assertJsonPath('data.product.variants.1.images', []);
    }

    public function test_the_photos_cost_one_query_however_many_variants(): void
    {
        $count = function (int $variants): int {
            $product = Product::factory()->create(['slug' => "box-{$variants}"]);
            foreach (range(1, $variants) as $i) {
                ProductVariant::factory()->for($product)->create(['sku' => "FLO-BOX-{$variants}-{$i}"])
                    ->images()->create(['path' => "uploads/variants/{$i}.webp", 'sort_order' => 0]);
            }

            $queries = 0;
            DB::listen(function () use (&$queries): void {
                $queries++;
            });
            $this->getJson($this->url("products/box-{$variants}"))->assertOk();
            DB::flushQueryLog();

            return $queries;
        };

        // Reads what a request keeps for the next one, such as the settings.
        $count(2);
        $this->app['events']->forget('Illuminate\Database\Events\QueryExecuted');
        $one = $count(1);
        $this->app['events']->forget('Illuminate\Database\Events\QueryExecuted');
        $five = $count(5);

        $this->assertSame($one, $five);
    }
}
