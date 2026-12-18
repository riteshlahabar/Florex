<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Colour;
use Florex\Catalog\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The product record and its screen: adding one, and the colour relation.
 *
 * Variants - prices, defaults, stock - have their own file,
 * `ProductVariantAdminTest`; adding several with photos is in
 * `CreateProductWithVariantsTest`.
 *
 * The colour tests are the ones worth more than the CRUD here: a screen with
 * no colour field must leave the colours alone rather than clearing them, and
 * a screen that has one must be able to clear them deliberately. Those two
 * read identically in a controller and are opposites for the customer.
 */
class ProductAdminTest extends AdminTestCase
{
    public function test_a_manager_can_add_a_product_with_its_first_variant(): void
    {
        Storage::fake(ImageStore::DISK);
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.store'), [
                'category_id' => (string) $category->id,
                'name' => 'Red Roses Bunch',
                'sku' => 'FLO-ROSE-010',
                'short_description' => 'Twelve red roses, hand-tied.',
                'tax_rate' => '5',
                'main_desktop_file' => UploadedFile::fake()->image('roses.jpg', 900, 900),
                'contains' => "12 red roses\n\nWrapping paper\n",
                'is_active' => '1',
                'variants' => [['name' => 'Bunch of 12', 'sku' => 'FLO-ROSE-010-M', 'price' => '795', 'unit' => 'piece', 'mrp' => '995']],
            ]);

        $product = Product::query()->firstOrFail();

        $response->assertRedirect(route('admin.catalog.products.edit', $product));

        $this->assertSame('red-roses-bunch', $product->slug);
        // One item per line, blanks dropped - nobody types JSON.
        $this->assertSame(['12 red roses', 'Wrapping paper'], $product->contains);
        $this->assertSame(500, $product->tax_rate_bp);
        $this->assertSame(ProductImageKind::MainDesktop, $product->allImages()->sole()->kind);
    }

    public function test_a_new_product_needs_a_short_description_and_a_main_desktop_image(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->post(route('admin.catalog.products.store'), [
                'category_id' => (string) $category->id,
                'name' => 'No photo',
                'sku' => 'FLO-ROSE-011',
            ])
            ->assertSessionHasErrors(['short_description', 'main_desktop_file', 'variants']);

        $this->assertSame(0, Product::query()->count());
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
                'short_description' => 'Roses.',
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

    public function test_a_refused_save_keeps_the_colours_ticked(): void
    {
        $category = Category::factory()->create();
        [$red, $white] = Colour::factory()->count(2)->create()->all();

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->from(route('admin.catalog.products.create'))
            ->post(route('admin.catalog.products.store'), [
                '_form' => 'product',
                'category_id' => (string) $category->id,
                'name' => 'Ticked colours',
                'sku' => 'FLO-ROSE-012',
                'colours' => ['', (string) $red->id, (string) $white->id],
            ])
            ->assertSessionHasErrors('short_description')->assertSessionHasInput('colours');

        $page = $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->get(route('admin.catalog.products.create'))
            ->assertOk()
            ->getContent();

        foreach ([$red, $white] as $colour) {
            $this->assertMatchesRegularExpression('/id="colour-'.$colour->id.'"[^>]*checked/s', $page);
        }
    }

    public function test_operations_cannot_reach_products(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.catalog.products.index'))
            ->assertForbidden();
    }
}
