<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;

/**
 * The variant price fields: MRP first, then selling price, and no discount
 * input - the discount is only ever derived from the two.
 */
class ProductFormPriceFieldsTest extends AdminTestCase
{
    public function test_mrp_comes_before_the_selling_price_and_there_is_no_discount_input(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $product->id]);

        $html = $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->get(route('admin.catalog.products.edit', $product))
            ->assertOk()
            ->assertSeeInOrder(['name="variants[0][mrp]"', 'name="variants[0][price]"'], false)
            ->getContent();

        $this->assertStringNotContainsString('data-discount-value', $html);
        $this->assertStringNotContainsString('Or set a discount', $html);
    }
}
