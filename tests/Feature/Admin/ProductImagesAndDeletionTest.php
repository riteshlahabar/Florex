<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Enums\ProductImageKind;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Catalog\Models\ProductVariant;
use Florex\Orders\Models\Order;
use Florex\Orders\Models\OrderItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;

/**
 * Product photos by kind (main desktop required, main mobile optional, desktop
 * and mobile galleries), variant images, and the guarded permanent delete of
 * products and categories.
 */
class ProductImagesAndDeletionTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_photos_of_every_kind_are_uploaded_and_the_main_one_is_replaced_in_place(): void
    {
        $product = $this->product();

        foreach (ProductImageKind::cases() as $kind) {
            $this->upload($product, $kind)->assertSessionHasNoErrors();
        }
        $oldMain = $this->main($product, ProductImageKind::MainDesktop)->path;

        $this->upload($product, ProductImageKind::MainDesktop)->assertSessionHasNoErrors();

        $this->assertSame(1, $product->allImages()->where('kind', ProductImageKind::MainDesktop->value)->count());
        $this->assertNotSame($oldMain, $this->main($product, ProductImageKind::MainDesktop)->path);
        Storage::disk(ImageStore::DISK)->assertMissing(substr($oldMain, strlen(ImageStore::PUBLIC_PREFIX)));
        // The shop's `images` are the desktop ones, main first; phones get their own.
        $this->assertSame(ProductImageKind::MainDesktop, $product->images()->get()->first()->kind);
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(2, $product->mobileImages()->count());
    }

    public function test_the_main_desktop_image_cannot_be_removed_but_a_gallery_photo_can(): void
    {
        $product = $this->product();
        $this->upload($product, ProductImageKind::MainDesktop);
        $this->upload($product, ProductImageKind::GalleryMobile);

        $this->asManager()->delete(route('admin.catalog.products.images.destroy', [$product, $this->main($product, ProductImageKind::MainDesktop)]))
            ->assertSessionHasErrors('photo');

        $mobile = $this->main($product, ProductImageKind::GalleryMobile);
        $this->asManager()->delete(route('admin.catalog.products.images.destroy', [$product, $mobile]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $product->allImages()->count());
        Storage::disk(ImageStore::DISK)->assertMissing(substr($mobile->path, strlen(ImageStore::PUBLIC_PREFIX)));
    }

    public function test_another_products_photo_cannot_be_reached_through_this_product(): void
    {
        $product = $this->product();
        $other = $this->product('FLO-ROSE-099', 'Other');
        $this->upload($other, ProductImageKind::GalleryMobile);

        $this->asManager()
            ->delete(route('admin.catalog.products.images.destroy', [$product, $this->main($other, ProductImageKind::GalleryMobile)]))
            ->assertNotFound();
    }

    public function test_a_never_ordered_product_is_deleted_with_its_variants_and_photos(): void
    {
        $product = $this->product();
        ProductVariant::factory()->create(['product_id' => $product->id]);
        $this->upload($product, ProductImageKind::MainDesktop);
        $path = $this->main($product, ProductImageKind::MainDesktop)->path;

        $this->asManager()->delete(route('admin.catalog.products.destroy', $product))
            ->assertRedirect(route('admin.catalog.products.index'));

        $this->assertNull(Product::query()->find($product->id));
        $this->assertSame(0, ProductVariant::query()->count());
        $this->assertSame(0, ProductImage::query()->count());
        Storage::disk(ImageStore::DISK)->assertMissing(substr($path, strlen(ImageStore::PUBLIC_PREFIX)));
    }

    public function test_the_list_offers_a_toggle_and_a_delete_for_each_product(): void
    {
        $product = $this->product();

        $this->asManager()->get(route('admin.catalog.products.index'))
            ->assertOk()
            ->assertSee('id="product-active-'.$product->id.'"', false)
            ->assertSee('aria-label="Edit '.e($product->name).'"', false)
            ->assertSee('aria-label="Delete '.e($product->name).'"', false)
            ->assertSee('action="'.route('admin.catalog.products.destroy', $product).'"', false)
            ->assertDontSee('Switch off');
    }

    public function test_an_ordered_product_cannot_be_deleted_and_its_history_stays(): void
    {
        $product = $this->product();
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        $order = Order::factory()->confirmed()->create();
        OrderItem::query()->create([
            'order_id' => $order->id, 'product_variant_id' => $variant->id, 'product_name' => $product->name,
            'variant_name' => $variant->name, 'sku' => $variant->sku, 'quantity' => 1,
            'unit_price_paise' => 79500, 'line_total_paise' => 79500,
        ]);

        $this->asManager()->delete(route('admin.catalog.products.destroy', $product))
            ->assertSessionHasErrors(['product' => "{$product->name} cannot be deleted: it has 1 order line. Make it inactive instead - it disappears from the shop and its history stays intact."]);

        $this->assertNotNull(Product::query()->find($product->id));
        $this->assertSame(1, OrderItem::query()->count());
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $parent = Category::factory()->create(['name' => 'Roses']);
        Product::factory()->create(['category_id' => $parent->id]);

        $this->asManager()->delete(route('admin.catalog.categories.destroy', $parent))
            ->assertSessionHasErrors(['category' => 'Roses cannot be deleted while it has 1 product. Reassign or remove them first, or switch the category off instead.']);

        $this->assertNotNull(Category::query()->find($parent->id));
    }

    public function test_an_empty_category_is_deleted_with_its_image(): void
    {
        $this->asManager()->post(route('admin.catalog.categories.store'), [
            'name' => 'Orchids', 'image_file' => UploadedFile::fake()->image('o.jpg', 400, 400), 'is_active' => '1',
        ])->assertSessionHasNoErrors();
        $category = Category::query()->where('name', 'Orchids')->sole();

        $this->asManager()->delete(route('admin.catalog.categories.destroy', $category))
            ->assertRedirect(route('admin.catalog.categories.index'));

        $this->assertNull(Category::query()->find($category->id));
        Storage::disk(ImageStore::DISK)->assertMissing(substr((string) $category->image, strlen(ImageStore::PUBLIC_PREFIX)));
    }

    public function test_the_delete_question_shows_the_name_as_it_is_written(): void
    {
        $category = Category::factory()->create(['name' => "Mother's & More"]);
        $product = Product::factory()->create(['name' => "Mother's & More"]);

        foreach ([route('admin.catalog.categories.edit', $category), route('admin.catalog.products.edit', $product)] as $page) {
            $html = (string) $this->asManager()->get($page)->assertOk()->getContent();

            $this->assertStringContainsString('confirm('.Js::from("Delete Mother's & More permanently?").')', $html);
            $this->assertStringNotContainsString('&amp;#039;', $html);
        }
    }

    public function test_a_variant_needs_an_mrp_and_can_carry_its_own_image(): void
    {
        $product = $this->product();

        $form = ['category_id' => (string) $product->category_id, 'name' => $product->name, 'sku' => $product->sku, 'short_description' => 'Roses.'];
        $variant = ['name' => 'Bunch of 12', 'sku' => 'FLO-ROSE-010-M', 'price' => '795'];

        $this->asManager()->patch(route('admin.catalog.products.update', $product), [...$form, 'variants' => [$variant]])
            ->assertSessionHasErrors('variants.0.mrp');

        $this->asManager()->patch(route('admin.catalog.products.update', $product), [...$form, 'variants' => [[
            ...$variant, 'unit' => 'piece', 'mrp' => '995', 'image_files' => [UploadedFile::fake()->image('v.jpg', 400, 400)],
        ]]])->assertSessionHasNoErrors();

        $this->assertStringStartsWith('uploads/variants/', (string) ProductVariant::query()->sole()->images()->value('path'));
    }

    private function upload(Product $product, ProductImageKind $kind)
    {
        return $this->asManager()->post(route('admin.catalog.products.images.store', $product), [
            'photo' => UploadedFile::fake()->image('p.jpg', 800, 800),
            'photo_kind' => $kind->value,
        ]);
    }

    private function main(Product $product, ProductImageKind $kind): ProductImage
    {
        return $product->allImages()->where('kind', $kind->value)->latest('id')->firstOrFail();
    }

    private function asManager(): static
    {
        return $this->actingAs($this->admin(AdminRole::Manager), 'admin');
    }
}
