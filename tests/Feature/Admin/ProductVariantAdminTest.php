<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Actions\GetDisplayPriceAction;
use Florex\Catalog\Http\Livewire\Admin\ProductsTable;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Catalog\Repositories\ProductVariantRepository;
use Livewire\Livewire;

/**
 * Variants, saved with their product on its edit screen - the thing that carries a
 * FLOREX price and the count of what is on hand.
 *
 * Some things here are worth more than the CRUD:
 *
 * - **A variant price entered through a form arrives as a string.** The
 *   delivery screens shipped a live 500 on exactly this: the `integer` rule
 *   accepts `"7500"` without converting it and MoneyCast refuses one, and the
 *   test that passed an int is what made it invisible. Every price test below
 *   posts a string, as a browser does.
 * - **At most one default variant.** With two, GetDisplayPriceAction's
 *   `firstWhere('is_default', true)` makes the quoted price depend on load
 *   order, and nothing errors.
 * - **A variant is only reachable from its own product's form.**
 * - **Stock on the form can be stale.** Only a number the admin changed is saved.
 */
class ProductVariantAdminTest extends AdminTestCase
{
    public function test_a_price_submitted_as_a_string_is_stored_as_integer_paise(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                // Exactly what a browser submits. An `integer` rule would
                // accept this and hand MoneyCast a string, which it refuses.
                'price' => '795.50',
                'unit' => 'piece', 'mrp' => '995',
                'is_active' => '1',
            ]]))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $variant = ProductVariant::query()->firstOrFail();

        $this->assertSame(79550, $variant->price_paise->paise);
        $this->assertSame(99500, $variant->mrp_paise->paise);
    }

    public function test_stock_is_entered_on_the_variant_and_stored_as_a_whole_number(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                'price' => '795',
                'unit' => 'piece', 'mrp' => '795',
                'stock' => '40',
                'is_active' => '1',
            ]]))
            ->assertSessionHasNoErrors();

        $this->assertSame(40, ProductVariant::query()->firstOrFail()->stock);
    }

    public function test_a_negative_stock_is_refused_with_its_own_message(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                'price' => '795',
                'unit' => 'piece', 'mrp' => '795',
                'stock' => '-5',
                'is_active' => '1',
            ]]))
            ->assertSessionHasErrors(['variants.0.stock' => 'Stock cannot be negative. Enter 0 if there is none.']);

        $this->assertSame(0, ProductVariant::query()->count());
    }

    /**
     * Rule 5 keeps the human confirmation step in charge of whether a sale
     * happens, so an empty variant is still on sale and still buyable.
     */
    public function test_a_variant_with_no_stock_is_still_quoted_and_sellable(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->withStock(0)->create([
            'product_id' => $product->id,
            'is_default' => true,
        ]);

        $this->assertTrue((bool) $variant->is_active);
        $this->assertNotNull(app(GetDisplayPriceAction::class)->handle($product->refresh()));
        $this->assertNotNull(app(ProductVariantRepository::class)->findSellable($variant->id));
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
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Single stem',
                'sku' => 'FLO-ROSE-010-S',
                'price' => '9.99',
                'unit' => 'piece', 'mrp' => '10',
                'is_active' => '1',
            ]]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1000, ProductVariant::query()->firstOrFail()->mrp_paise->paise);
    }

    public function test_a_selling_price_above_the_mrp_is_refused_on_the_selling_price(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Bunch of 12',
                'sku' => 'FLO-ROSE-010-M',
                'price' => '995',
                // Would advertise a negative saving.
                'unit' => 'piece', 'mrp' => '795',
                'is_active' => '1',
            ]]))
            ->assertSessionHasErrors(['variants.0.price' => 'The selling price cannot be above the MRP.'])
            ->assertSessionDoesntHaveErrors('variants.0.mrp');

        $this->assertSame(0, ProductVariant::query()->count());
    }

    public function test_marking_a_variant_default_clears_the_previous_one(): void
    {
        $product = $this->product();
        $first = ProductVariant::factory()->create([
            'product_id' => $product->id, 'is_default' => true, 'is_active' => true,
        ]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'name' => 'Bunch of 24',
                'sku' => 'FLO-ROSE-010-L',
                'price' => '1495',
                'unit' => 'piece', 'mrp' => '1495',
                'is_active' => '1',
            ]], ['default_variant' => '0']))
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
     * The IDOR: without the check, this form would repoint another product's
     * variant, and the write would look legitimate.
     */
    public function test_a_variant_of_another_product_cannot_be_edited(): void
    {
        $mine = $this->product();
        $other = $this->product('FLO-LILY-001', 'Lilies Bunch');
        $variant = ProductVariant::factory()->create(['product_id' => $other->id, 'name' => 'Untouched']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $mine), $this->form($mine, [[
                'id' => (string) $variant->id, 'name' => 'Stolen', 'sku' => $variant->sku, 'price' => '100', 'unit' => 'piece', 'mrp' => '100',
            ]]))
            ->assertSessionHasErrors('variants.0.id');

        $this->assertSame('Untouched', $variant->refresh()->name);
        $this->assertSame($other->id, $variant->product_id);
    }

    public function test_saved_variants_are_edited_and_new_ones_added_in_one_save(): void
    {
        $product = $this->product();
        $saved = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 10, 'is_default' => true]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [
                ['id' => (string) $saved->id, 'name' => 'Small', 'sku' => $saved->sku, 'price' => '850', 'unit' => 'piece', 'mrp' => '900', 'stock' => '12', 'stock_was' => '10', 'is_active' => '0'],
                ['name' => 'Medium', 'sku' => 'FLO-ROSE-010-M', 'price' => '950', 'unit' => 'piece', 'mrp' => '950', 'is_active' => '1'],
                ['name' => 'Large', 'sku' => 'FLO-ROSE-010-L', 'price' => '1950', 'unit' => 'piece', 'mrp' => '1950', 'is_active' => '1'],
                // An empty row is not a variant.
                ['name' => '', 'sku' => '', 'price' => '', 'mrp' => '', 'stock' => '0', 'is_active' => '1'],
            ], ['default_variant' => '2']))
            ->assertSessionHasNoErrors();

        $saved->refresh();
        $this->assertSame([85000, 12, false], [$saved->price_paise->paise, $saved->stock, $saved->is_active]);
        $this->assertSame(3, $product->variants()->count());
        $this->assertSame('Large', $product->variants()->where('is_default', true)->sole()->name);
    }

    /** An order took two units while the page was open. */
    public function test_an_untouched_stock_field_does_not_undo_a_sale(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'stock' => 8]);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->patch(route('admin.catalog.products.update', $product), $this->form($product, [[
                'id' => (string) $variant->id, 'name' => 'Renamed', 'sku' => $variant->sku, 'price' => '850', 'unit' => 'piece', 'mrp' => '850', 'stock' => '10', 'stock_was' => '10',
            ]]))
            ->assertSessionHasNoErrors();

        $variant->refresh();
        $this->assertSame(['Renamed', 8], [$variant->name, $variant->stock]);
        // Nothing sent about the sale switch, so it is left alone.
        $this->assertTrue($variant->is_active);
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

    /**
     * The product form as the edit page sends it, with these variant rows.
     *
     * @param  array<int, array<string, string>>  $variants
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function form(Product $product, array $variants, array $more = []): array
    {
        return [
            'category_id' => (string) $product->category_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'short_description' => 'Roses.',
            'variants' => $variants,
            ...$more,
        ];
    }
}
