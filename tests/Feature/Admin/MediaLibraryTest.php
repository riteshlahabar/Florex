<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductImage;
use Florex\Content\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * The media library and the product gallery that draws on it.
 */
class MediaLibraryTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
    }

    public function test_an_upload_is_renamed_and_recorded_against_the_admin(): void
    {
        $admin = $this->admin(AdminRole::ContentEditor);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.content.media.store'), [
                'image' => UploadedFile::fake()->image('../../evil name.png', 40, 30),
                'alt' => 'A red rose',
            ])
            ->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();

        $this->assertStringStartsWith('uploads/media/', $media->path);
        $this->assertStringNotContainsString('evil', $media->path);
        $this->assertSame(40, $media->width);
        $this->assertSame($admin->id, $media->uploaded_by);
        $this->assertSame($admin->id, $media->uploader?->id);
        Storage::disk('media')->assertExists(substr($media->path, strlen('uploads/')));
    }

    public function test_svg_is_refused(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.media.store'), [
                'image' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, Media::query()->count());
    }

    public function test_an_image_in_use_cannot_be_deleted(): void
    {
        $media = $this->uploaded();
        Category::factory()->create(['image' => $media->path]);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->delete(route('admin.content.media.destroy', $media))
            ->assertSessionHasErrors('media');

        $this->assertModelExists($media);
    }

    public function test_an_unused_image_is_deleted_with_its_file(): void
    {
        $media = $this->uploaded();

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->delete(route('admin.content.media.destroy', $media))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($media);
        Storage::disk('media')->assertMissing(substr($media->path, strlen('uploads/')));
    }

    public function test_the_library_needs_the_content_ability(): void
    {
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.content.media.index'))
            ->assertForbidden();
    }

    public function test_a_gallery_photo_can_be_uploaded_or_picked_from_the_library(): void
    {
        $product = Product::factory()->create();
        $media = $this->uploaded();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.catalog.products.images.store', $product), [
                'photo' => UploadedFile::fake()->image('cover.jpg'),
            ])->assertSessionHasNoErrors();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.catalog.products.images.store', $product), [
                'photo_path' => $media->path,
                'photo_alt' => 'Side view',
            ])->assertSessionHasNoErrors();

        $paths = $product->images()->orderBy('sort_order')->pluck('path')->all();
        $this->assertCount(2, $paths);
        $this->assertSame($media->path, $paths[1]);
        // The upload went through the library, not around it.
        $this->assertSame(2, Media::query()->count());
    }

    public function test_a_gallery_path_must_come_from_the_library(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.catalog.products.images.store', $product), [
                'photo_path' => '../.env',
            ])->assertSessionHasErrors('photo_path');

        $this->assertSame(0, $product->images()->count());
    }

    public function test_one_products_url_cannot_touch_another_products_photo(): void
    {
        $mine = Product::factory()->create();
        $theirs = Product::factory()->create();
        $image = ProductImage::query()->create(['product_id' => $theirs->id, 'path' => 'images/x.webp']);

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.catalog.products.images.destroy', [$mine, $image]))
            ->assertNotFound();

        $this->assertModelExists($image);
    }

    public function test_the_edit_screen_shows_the_gallery(): void
    {
        $product = Product::factory()->create();
        ProductImage::query()->create(['product_id' => $product->id, 'path' => 'images/florex/pink-tulip.webp']);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.catalog.products.edit', $product))
            ->assertOk()
            ->assertSee('images/florex/pink-tulip.webp')
            ->assertSee('Add photo');
    }

    private function uploaded(): Media
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.media.store'), ['image' => UploadedFile::fake()->image('a.png')]);

        return Media::query()->latest('id')->firstOrFail();
    }
}
