<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Livewire\Livewire;

/**
 * Products and their variants.
 *
 * Three things here are worth more than the CRUD:
 *
 * - **A variant price entered through a form arrives as a string.** The
 *   delivery screens shipped a live 500 on exactly this: the `integer` rule
 *   accepts `"7500"` without converting it and MoneyCast refuses one, and the
 *   test that passed an int is what made it invisible. Every price test below
 *   posts a string, as a browser does.
 * - **At most one default variant.** With two, GetDisplayPriceAction's
 *   `firstWhere('is_default', true)` makes the quoted price depend on load
 *   order, and nothing errors.
 * - **A variant is scoped to its product in the URL.** Without that,
 *   /products/7/variants/12 repoints another product's variant.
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

    public function test_a_price_submitted_as_a_string_is_stored_as_integer_paise(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.variants.store', $product), [
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                // Exactly what a browser submits. An `integer` rule would
                // accept this and hand MoneyCast a string, which it refuses.
                'price' => '795.50',
                'mrp' => '995',
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::query()->firstOrFail();

        $this->assertSame(79550, $variant->price_paise->paise);
        $this->assertSame(99500, $variant->mrp_paise->paise);
    }

    /**
     * `gte:price` would have compared these two as strings - by length - so
     * '10' against '9.99' is a 1p saving refused for having fewer characters.
     * The rule compares paise instead.
     */
    public function test_an_mrp_above_the_price_is_accepted_even_when_it_is_the_shorter_string(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.variants.store', $product), [
                'name' => 'Single stem',
                'sku' => 'FLO-ROSE-010-S',
                'price' => '9.99',
                'mrp' => '10',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1000, ProductVariant::query()->firstOrFail()->mrp_paise->paise);
    }

    public function test_an_mrp_below_the_price_is_refused(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.variants.store', $product), [
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                'price' => '995',
                // Would advertise a negative saving.
                'mrp' => '795',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('mrp');

        $this->assertSame(0, ProductVariant::query()->count());
    }

    public function test_marking_a_variant_default_clears_the_previous_one(): void
    {
        $product = $this->product();
        $first = ProductVariant::factory()->create([
            'product_id' => $product->id, 'is_default' => true, 'is_active' => true,
        ]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.variants.store', $product), [
                'name' => 'Bunch of 24',
                'sku' => 'FLO-ROSE-010-L',
                'price' => '1495',
                'is_default' => '1',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(false, $first->refresh()->is_default);
        $this->assertSame(1, ProductVariant::query()
            ->where('product_id', $product->id)
            ->where('is_default', true)
            ->count());
    }

    /**
     * Two defaults make the quoted price depend on load order, which is the
     * failure this guards: the panel, the grid and the API would disagree.
     */
    public function test_the_quoted_price_is_the_default_variant_not_the_cheapest(): void
    {
        $product = $this->product();
        ProductVariant::factory()->create([
            'product_id' => $product->id, 'price_paise' => 50000, 'is_default' => false, 'is_active' => true,
        ]);
        ProductVariant::factory()->create([
            'product_id' => $product->id, 'price_paise' => 120000, 'is_default' => true, 'is_active' => true,
        ]);

        $price = app(GetDisplayPriceAction::class)->handle($product->refresh());

        $this->assertSame(120000, $price?->price->paise);
    }

    /**
     * The IDOR. A top-level {variant} binding would let this URL repoint
     * another product's variant, and the write would look legitimate.
     */
    public function test_a_variant_cannot_be_edited_through_another_product_s_url(): void
    {
        $mine = $this->product();
        $other = $this->product('FLO-LILY-001', 'Lilies Bunch');
        $variant = ProductVariant::factory()->create(['product_id' => $other->id, 'name' => 'Untouched']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.variants.update', [$mine, $variant]), [
                'name' => 'Stolen',
                'sku' => $variant->sku,
                'price' => '100',
            ])
            ->assertNotFound();

        $this->assertSame('Untouched', $variant->refresh()->name);
        $this->assertSame($other->id, $variant->product_id);
    }

    public function test_editing_a_variant_price_cannot_take_it_off_sale(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'is_active' => true, 'price_paise' => 79500,
        ]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.variants.update', [$product, $variant]), [
                // The inline form carries no is_active field; the toggle owns it.
                'name' => $variant->name,
                'sku' => $variant->sku,
                'price' => '850',
            ])
            ->assertRedirect();

        $variant->refresh();

        $this->assertSame(85000, $variant->price_paise->paise);
        $this->assertSame(true, $variant->is_active);
    }

    public function test_a_product_with_no_active_variant_shows_as_having_no_price(): void
    {
        $withPrice = $this->product();
        ProductVariant::factory()->create(['product_id' => $withPrice->id, 'is_active' => true]);

        $this->product('FLO-LILY-001', 'Lilies Bunch');

        Livewire::actingAs($this->admin(AdminRole::Manager))
            ->test(ProductsTable::class)
            ->set('filters.sellable', 'no')
            ->assertViewHas('rows', fn ($rows): bool => $rows->total() === 1
                && $rows->first()->name === 'Lilies Bunch');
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

    private function product(string $sku = 'FLO-ROSE-010', string $name = 'Red Roses Bunch'): Product
    {
        return Product::factory()->create([
            'category_id' => Category::factory()->create()->id,
            'name' => $name,
            'sku' => $sku,
        ]);
    }
}
