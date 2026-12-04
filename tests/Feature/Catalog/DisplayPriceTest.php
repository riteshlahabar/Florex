<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use Florex\Catalog\Actions\FindCategoryAction;
use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Tests\Feature\DomainTestCase;

/**
 * The display-variant rule: the default active variant, else the cheapest
 * active one. One implementation, because the storefront card, the product page
 * and the API must quote the same price for the same flower.
 */
class DisplayPriceTest extends DomainTestCase
{
    private GetDisplayPriceAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = app(GetDisplayPriceAction::class);
    }

    public function test_the_default_variant_is_shown_even_when_it_is_not_the_cheapest(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 90000, isDefault: true);
        $this->variant($product, 10000);

        $this->assertSame(90000, $this->action->handle($product)->price->paise);
    }

    public function test_the_cheapest_active_variant_is_shown_when_there_is_no_default(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 90000);
        $this->variant($product, 30000);
        $this->variant($product, 50000);

        $this->assertSame(30000, $this->action->handle($product)->price->paise);
    }

    public function test_an_inactive_default_variant_is_ignored(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 90000, isDefault: true, isActive: false);
        $this->variant($product, 40000);

        $this->assertSame(40000, $this->action->handle($product)->price->paise);
    }

    public function test_an_inactive_cheaper_variant_is_ignored(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 100, isActive: false);
        $this->variant($product, 40000);

        $this->assertSame(40000, $this->action->handle($product)->price->paise);
    }

    public function test_a_product_with_no_active_variant_has_no_price(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 40000, isActive: false);

        $this->assertNull($this->action->handle($product));
    }

    public function test_the_discount_percent_is_derived_and_rounded_down(): void
    {
        $product = Product::factory()->create();
        // 801 off 1000 is 19.9% - must not advertise 20%.
        $this->variant($product, 80100, mrpPaise: 100000, isDefault: true);

        $display = $this->action->handle($product);

        $this->assertSame(19, $display->discountPercent);
        $this->assertTrue($display->hasDiscount());
    }

    public function test_no_mrp_means_no_discount(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 50000, mrpPaise: null, isDefault: true);

        $display = $this->action->handle($product);

        $this->assertSame(0, $display->discountPercent);
        $this->assertFalse($display->hasDiscount());
        $this->assertNull($display->mrp);
    }

    public function test_an_mrp_at_or_below_the_price_is_not_a_discount(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 50000, mrpPaise: 50000, isDefault: true);

        $this->assertSame(0, $this->action->handle($product)->discountPercent);
    }

    public function test_it_uses_eager_loaded_variants_without_extra_queries(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 30000);
        $this->variant($product, 70000, isDefault: true);

        $loaded = Product::query()->with('variants')->findOrFail($product->id);

        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });

        $display = $this->action->handle($loaded);

        $this->assertSame(70000, $display->price->paise);
        $this->assertSame(0, $queries, 'A product grid must not query once per card.');
    }

    public function test_the_api_shape_exposes_paise_and_a_display_string(): void
    {
        $product = Product::factory()->create();
        $this->variant($product, 79500, mrpPaise: 99500, isDefault: true);

        $payload = $this->action->handle($product)->toArray();

        $this->assertSame(79500, $payload['price']['paise']);
        $this->assertSame('₹795', $payload['price']['display']);
        $this->assertSame('₹995', $payload['mrp']['display']);
        $this->assertSame(20, $payload['discount_percent']);
        $this->assertTrue($payload['has_discount']);
    }

    public function test_a_category_is_found_by_slug(): void
    {
        $category = Category::factory()->create(['slug' => 'roses']);

        $this->assertSame($category->id, app(FindCategoryAction::class)->handle('roses')->id);
    }

    public function test_an_inactive_category_is_not_found(): void
    {
        Category::factory()->inactive()->create(['slug' => 'retired']);

        $this->assertNull(app(FindCategoryAction::class)->handle('retired'));
    }

    public function test_an_unknown_category_slug_returns_null(): void
    {
        $this->assertNull(app(FindCategoryAction::class)->handle('no-such-category'));
    }

    private function variant(
        Product $product,
        int $pricePaise,
        ?int $mrpPaise = null,
        bool $isDefault = false,
        bool $isActive = true,
    ): ProductVariant {
        return ProductVariant::factory()->create([
            'product_id' => $product->id,
            'price_paise' => $pricePaise,
            'mrp_paise' => $mrpPaise,
            'is_default' => $isDefault,
            'is_active' => $isActive,
        ]);
    }
}
