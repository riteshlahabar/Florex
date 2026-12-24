<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * Choosing a variant swaps its SKU as well as its price (each rendered by the
 * server into a template), and the PIN check reloads on the chosen option.
 */
class ProductPageVariantSkuTest extends StorefrontTestCase
{
    private Product $product;

    private ProductVariant $small;

    private ProductVariant $large;

    protected function setUp(): void
    {
        parent::setUp();

        $this->product = Product::factory()->create(['is_active' => true]);
        $this->small = ProductVariant::factory()->for($this->product)->create(['sku' => 'FLO-ROSE-010-S', 'is_active' => true, 'is_default' => true, 'sort_order' => 1]);
        $this->large = ProductVariant::factory()->for($this->product)->create(['sku' => 'FLO-ROSE-010-L', 'is_active' => true, 'is_default' => false, 'sort_order' => 2]);
    }

    public function test_each_variant_sku_is_rendered_for_the_script_to_swap(): void
    {
        $html = (string) $this->get(route('product', $this->product->slug))->assertOk()->getContent();

        $this->assertStringContainsString('<template data-sku-for="'.$this->small->id.'">FLO-ROSE-010-S</template>', $html);
        $this->assertStringContainsString('<template data-sku-for="'.$this->large->id.'">FLO-ROSE-010-L</template>', $html);
        $this->assertStringContainsString('<b data-variant-sku>FLO-ROSE-010-S</b>', $html);
        $this->assertStringContainsString('name="variant" value="'.$this->small->id.'" data-variant-keep', $html);
    }

    public function test_the_pin_check_reloads_on_the_chosen_variant(): void
    {
        $this->signIn();
        $html = (string) $this->get(route('product', ['slug' => $this->product->slug, 'pincode' => '422001', 'variant' => $this->large->id]))
            ->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#value="'.$this->large->id.'"\s+checked#', $html);
        $this->assertStringContainsString('<b data-variant-sku>FLO-ROSE-010-L</b>', $html);
        $this->assertStringContainsString('name="variant" value="'.$this->large->id.'" data-variant-keep', $html);
    }

    public function test_a_meta_title_that_names_the_brand_is_not_suffixed_again(): void
    {
        $this->setSettings(['brand.name' => 'FLOREX']);
        $this->product->update(['meta_title' => 'Red Roses | FLOREX']);

        $this->get(route('product', $this->product->slug))
            ->assertOk()->assertSee('<title>Red Roses | FLOREX</title>', false);
    }

    public function test_an_unknown_or_out_of_stock_variant_falls_back_to_the_quoted_one(): void
    {
        $other = ProductVariant::factory()->create(['sku' => 'FLO-OTHER-001', 'is_active' => true]);

        $this->get(route('product', ['slug' => $this->product->slug, 'variant' => $other->id]))
            ->assertOk()->assertSee('<b data-variant-sku>FLO-ROSE-010-S</b>', false);
    }
}
