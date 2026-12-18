<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * "Add a product" saves the product, its variants and every photo together,
 * or nothing at all - rows and files.
 */
class CreateProductWithVariantsTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }

    public function test_a_product_three_variants_and_all_photos_are_saved_at_once(): void
    {
        $this->post(route('admin.catalog.products.store'), $this->form(['default_variant' => '1']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Product Red Roses added with 3 variants.');

        $product = Product::query()->sole();
        $this->assertSame(['A', 'B', 'C'], $product->variants()->orderBy('id')->pluck('name')->all());
        $this->assertSame('B', $product->variants()->where('is_default', true)->sole()->name);
        $this->assertSame(4, $product->allImages()->count());
        // Four product photos and one per variant.
        $this->assertCount(7, Storage::disk(ImageStore::DISK)->allFiles());
        $this->get(route('admin.catalog.products.edit', $product))->assertOk()->assertSee('name="variants[2][id]"', false);
    }

    public function test_the_first_variant_is_the_default_unless_another_is_chosen(): void
    {
        $this->post(route('admin.catalog.products.store'), $this->form())->assertSessionHasNoErrors();

        $this->assertSame('A', ProductVariant::query()->where('is_default', true)->sole()->name);
    }

    public function test_nothing_is_left_behind_when_one_variant_cannot_be_saved(): void
    {
        $this->failWhenSaving('C');

        $this->post(route('admin.catalog.products.store'), $this->form())->assertServerError();

        $this->assertSame([0, 0, 0], [Product::query()->count(), ProductVariant::query()->count(), ProductImage::query()->count()]);
        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_a_failed_edit_keeps_the_old_photo_file(): void
    {
        $this->post(route('admin.catalog.products.store'), $this->form())->assertSessionHasNoErrors();
        $product = Product::query()->sole();
        $variant = $product->variants()->orderBy('id')->firstOrFail();
        $photos = $variant->images()->pluck('path')->all();
        $files = Storage::disk(ImageStore::DISK)->allFiles();
        $this->failWhenSaving('D');

        $this->patch(route('admin.catalog.products.update', $product), $this->form(['variants' => [
            [...$this->variant('A'), 'id' => (string) $variant->id],
            $this->variant('D'),
        ]]))->assertServerError();

        $this->assertSame($files, Storage::disk(ImageStore::DISK)->allFiles());
        $this->assertSame($photos, $variant->images()->pluck('path')->all());
    }

    public function test_errors_are_on_their_own_row_and_every_row_keeps_what_was_typed(): void
    {
        ProductVariant::factory()->create(['sku' => 'FLO-TAKEN-001']);
        $form = $this->form();
        $form['variants'][1]['sku'] = $form['variants'][0]['sku'];
        $form['variants'][2] = [...$form['variants'][2], 'sku' => 'FLO-TAKEN-001', 'price' => '900', 'mrp' => '100'];

        $this->from(route('admin.catalog.products.create'))
            ->post(route('admin.catalog.products.store'), $form)
            ->assertRedirect(route('admin.catalog.products.create'));

        $this->get(route('admin.catalog.products.create'))
            ->assertOk()
            ->assertSee('<div class="invalid-feedback d-block" id="variants-1-sku-error" role="alert">Another variant in this form has the same SKU.', false)
            ->assertSee('<div class="invalid-feedback d-block" id="variants-2-sku-error" role="alert">Another variant already uses that SKU.', false)
            ->assertSee('<div class="invalid-feedback d-block" id="variants-2-price-error" role="alert">The selling price cannot be above the MRP.', false)
            ->assertDontSee('<div class="invalid-feedback d-block" id="variants-0-', false)
            ->assertSee('name="variants[2][name]"', false)
            ->assertSee('value="FLO-TAKEN-001"', false)
            ->assertSee('Please choose this photo again.')
            ->assertDontSee('Save the product first');
    }

    public function test_the_first_row_is_on_the_page_without_a_script(): void
    {
        $this->get(route('admin.catalog.products.create'))
            ->assertOk()
            ->assertSee('name="variants[0][image_files][]"', false)
            ->assertSee('name="gallery_desktop_files[]"', false);
    }

    public function test_a_wrong_price_on_one_variant_saves_nothing_and_names_that_field(): void
    {
        $form = $this->form();
        $form['variants'][1]['price'] = 'abc';

        $this->post(route('admin.catalog.products.store'), $form)
            ->assertSessionHasErrors(['variants.1.price' => 'A price is in rupees, e.g. 795 or 795.50.'])
            ->assertSessionDoesntHaveErrors(['variants.0.price', 'variants.2.price', 'name']);

        $this->assertSame([0, 0], [Product::query()->count(), ProductVariant::query()->count()]);
    }

    public function test_editing_saves_the_product_and_its_variants_in_one_save(): void
    {
        $this->post(route('admin.catalog.products.store'), $this->form())->assertSessionHasNoErrors();
        $product = Product::query()->sole();
        $variants = $product->variants()->orderBy('id')->get();
        $form = $this->form(['name' => 'Red Roses Deluxe', 'variants' => [
            [...$this->variant('A'), 'id' => (string) $variants[0]->id, 'name' => 'Small', 'price' => '850', 'mrp' => '995'],
            [...$this->variant('B'), 'id' => (string) $variants[1]->id],
            [...$this->variant('C'), 'id' => (string) $variants[2]->id],
            $this->variant('D'),
        ]]);
        unset($form['main_desktop_file'], $form['main_mobile_file'], $form['gallery_desktop_files']);

        $this->patch(route('admin.catalog.products.update', $product), $form)->assertSessionHasNoErrors();

        $this->assertSame('Red Roses Deluxe', $product->refresh()->name);
        $this->assertSame(['Small', 'B', 'C', 'D'], $product->variants()->orderBy('id')->pluck('name')->all());
        $this->assertSame(85000, $variants[0]->refresh()->price_paise->paise);
        $this->assertSame(4, $product->allImages()->count());

        // Edit uses the same two columns: each photo kind is half a row.
        $this->get(route('admin.catalog.products.edit', $product))
            ->assertOk()
            ->assertSee('class="col-md-6 pb-3 border-bottom" data-photo-kind="main_desktop"', false)
            ->assertSee('name="variants[3][id]"', false);
    }

    private function failWhenSaving(string $name): void
    {
        ProductVariant::saving(function (ProductVariant $variant) use ($name): void {
            throw_if($variant->name === $name, new RuntimeException('That variant failed.'));
        });
    }

    /**
     * @param  array<string, mixed>  $more
     * @return array<string, mixed>
     */
    private function form(array $more = []): array
    {
        return [
            'category_id' => (string) Category::factory()->create()->id,
            'name' => 'Red Roses',
            'sku' => 'FLO-ROSE-010',
            'short_description' => 'Twelve red roses.',
            'main_desktop_file' => $this->photo(),
            'main_mobile_file' => $this->photo(),
            'gallery_desktop_files' => [$this->photo(), $this->photo()],
            'variants' => [$this->variant('A'), $this->variant('B'), $this->variant('C')],
            ...$more,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function variant(string $name): array
    {
        return [
            'name' => $name, 'sku' => 'FLO-ROSE-010-'.$name, 'price' => '795', 'unit' => 'piece', 'mrp' => '995', 'stock' => '10',
            'is_active' => '1', 'image_files' => [$this->photo()],
        ];
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('p.jpg', 60, 60);
    }
}
