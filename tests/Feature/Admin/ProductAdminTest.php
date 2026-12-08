<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;

/**
 * The product record and its screen: adding one, and the colour relation.
 *
 * Variants - prices, defaults, stock, product-scoped URLs - are their own
 * screen and their own file, `ProductVariantAdminTest`.
 *
 * The colour tests are the ones worth more than the CRUD here: a screen with
 * no colour field must leave the colours alone rather than clearing them, and
 * a screen that has one must be able to clear them deliberately. Those two
 * read identically in a controller and are opposites for the customer.
 */
class ProductAdminTest extends AdminTestCase
{
    public function test_a_manager_can_add_a_product_and_is_sent_to_finish_it(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.store'), [
                'category_id' => (string) $category->id,
                'name' => 'Red Roses Bunch',
                'sku' => 'FLO-ROSE-010',
                'contains' => "12 red roses\n\nWrapping paper\n",
                'is_active' => '1',
            ]);

        $product = Product::query()->firstOrFail();

        // To the edit screen, not the list: it has no variant yet, so it has
        // no price and cannot be bought. The next step is on that page.
        $response->assertRedirect(route('admin.catalog.products.edit', $product));

        $this->assertSame('red-roses-bunch', $product->slug);
        // One item per line, blanks dropped - nobody types JSON.
        $this->assertSame(['12 red roses', 'Wrapping paper'], $product->contains);
    }

    public function test_colours_can_be_cleared_as_well_as_set(): void
    {
        $product = $this->product();
        $colour = Colour::factory()->create();
        $product->colours()->sync([$colour->id]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), [
                'category_id' => (string) $product->category_id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                // The form always posts one empty entry, so "no colours" is a
                // real submission rather than an absent field. Absent would
                // mean "leave them alone" and clearing would be impossible.
                'colours' => [''],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $product->refresh()->colours()->count());
    }

    public function test_a_product_saved_by_a_screen_with_no_colour_field_keeps_its_colours(): void
    {
        $product = $this->product();
        $colour = Colour::factory()->create();
        $product->colours()->sync([$colour->id]);

        // The toggle on the list screen posts nothing but a CSRF token.
        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.toggle', $product))
            ->assertRedirect();

        $this->assertSame(1, $product->refresh()->colours()->count());
    }

    public function test_operations_cannot_reach_products(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.catalog.products.index'))
            ->assertForbidden();
    }
}
