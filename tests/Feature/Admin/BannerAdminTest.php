<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Http\Livewire\Admin\BannersTable;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Banners: desktop image (required), optional mobile image, optional redirect
 * link, display order, on/off - images uploaded on the banner form itself, a
 * guarded permanent delete, and import-only CSV.
 */
class BannerAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_a_banner_is_created_with_desktop_and_mobile_images(): void
    {
        $this->asEditor()->post(route('admin.content.banners.store'), [
            'title' => 'Valentine roses',
            'image_file' => UploadedFile::fake()->image('wide.jpg', 1600, 600),
            'mobile_image_file' => UploadedFile::fake()->image('tall.jpg', 600, 900),
            'cta_link' => '/shop',
            'sort_order' => '2',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $banner = Banner::query()->sole();

        $this->assertStringStartsWith('uploads/banners/', $banner->image);
        $this->assertStringStartsWith('uploads/banners/', (string) $banner->mobile_image);
        $this->assertNull($banner->cta_text);
        $this->assertSame('/shop', $banner->cta_link);
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($banner->image));
    }

    public function test_a_new_banner_needs_a_desktop_image_and_a_display_order(): void
    {
        $this->asEditor()->post(route('admin.content.banners.store'), ['title' => 'No image'])
            ->assertSessionHasErrors(['image_file', 'sort_order']);

        $this->assertSame(0, Banner::query()->count());
    }

    public function test_a_non_image_upload_is_refused(): void
    {
        $this->asEditor()->post(route('admin.content.banners.store'), [
            'title' => 'Bad file',
            'image_file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
            'sort_order' => '1',
        ])->assertSessionHasErrors('image_file');
    }

    public function test_replacing_and_removing_images_deletes_the_old_files(): void
    {
        $banner = $this->bannerWithImages();
        $oldDesktop = $banner->image;
        $oldMobile = (string) $banner->mobile_image;

        $this->asEditor()->patch(route('admin.content.banners.update', $banner), [
            'title' => $banner->title,
            'image_file' => UploadedFile::fake()->image('new.jpg', 1600, 600),
            'remove_mobile_image' => '1',
            'sort_order' => '1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertNotSame($oldDesktop, $banner->image);
        $this->assertNull($banner->mobile_image);
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($oldDesktop));
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($oldMobile));
    }

    public function test_a_banner_is_deleted_with_its_files(): void
    {
        $banner = $this->bannerWithImages();
        $files = [$banner->image, (string) $banner->mobile_image];

        $this->asEditor()->delete(route('admin.content.banners.destroy', $banner))
            ->assertRedirect(route('admin.content.banners.index'));

        $this->assertSame(0, Banner::query()->count());
        foreach ($files as $path) {
            Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($path));
        }
    }

    public function test_a_banner_chosen_in_a_homepage_section_cannot_be_deleted(): void
    {
        $banner = $this->bannerWithImages();
        HomeSection::query()->create([
            'type' => HomeSectionType::HeroSlider, 'config' => ['banner_ids' => [$banner->id]], 'is_active' => true,
        ]);

        $this->asEditor()->delete(route('admin.content.banners.destroy', $banner))
            ->assertSessionHasErrors('banner');

        $this->assertSame(1, Banner::query()->count());
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($banner->image));
    }

    public function test_a_file_another_record_uses_is_kept(): void
    {
        $first = $this->bannerWithImages();
        $second = Banner::query()->create([
            'title' => 'Same picture', 'image' => $first->image, 'sort_order' => 2, 'is_active' => true,
        ]);

        $this->asEditor()->delete(route('admin.content.banners.destroy', $first));

        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($second->image));
    }

    public function test_banners_have_no_export(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');

        Livewire::test(BannersTable::class)
            ->assertDontSee('Export')
            ->call('export', 'csv')
            ->assertNoRedirect();
    }

    private function bannerWithImages(): Banner
    {
        $this->asEditor()->post(route('admin.content.banners.store'), [
            'title' => 'Roses '.uniqid(),
            'image_file' => UploadedFile::fake()->image('wide.jpg', 1600, 600),
            'mobile_image_file' => UploadedFile::fake()->image('tall.jpg', 600, 900),
            'sort_order' => '1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        return Banner::query()->latest('id')->firstOrFail();
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }

    private function diskPath(string $publicPath): string
    {
        return substr($publicPath, strlen(ImageStore::PUBLIC_PREFIX));
    }
}
