<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Content\Http\Livewire\Admin\BannersTable;
use Florex\Content\Models\Banner;
use Illuminate\Http\UploadedFile;

/**
 * Banner CSV import adds banners only: an existing heading is refused rather
 * than overwritten, image paths must name files already on the server, and a
 * bad row imports nothing.
 */
class BannerImportTest extends AdminTestCase
{
    private const IMAGE = 'images/florex/pink-rose-bouquet.webp';

    public function test_new_banners_are_added_from_a_sheet(): void
    {
        $this->import([
            ['Spring tulips', 'Fresh in', self::IMAGE, '', '', '/shop', '', '', '3', 'Active'],
        ])->assertSessionHasNoErrors();

        $banner = Banner::query()->sole();
        $this->assertSame(self::IMAGE, $banner->image);
        $this->assertSame(3, $banner->sort_order);
    }

    public function test_an_existing_heading_is_refused_and_left_unchanged(): void
    {
        Banner::query()->create(['title' => 'Spring tulips', 'image' => self::IMAGE, 'sort_order' => 1, 'is_active' => true]);

        $this->import([
            ['Spring tulips', 'Overwrite?', self::IMAGE, '', '', '', '', '', '9', 'Inactive'],
        ])->assertSessionHasErrors();

        $banner = Banner::query()->sole();
        $this->assertNull($banner->subtitle);
        $this->assertSame(1, $banner->sort_order);
        $this->assertTrue($banner->is_active);
    }

    public function test_an_image_path_with_no_file_behind_it_imports_nothing(): void
    {
        $this->import([
            ['Good row', '', self::IMAGE, '', '', '', '', '', '1', 'Active'],
            ['Typo row', '', 'images/florex/does-not-exist.webp', '', '', '', '', '', '2', 'Active'],
        ])->assertSessionHasErrors();

        $this->assertSame(0, Banner::query()->count());
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function import(array $rows)
    {
        $csv = implode("\n", array_map(
            fn (array $row): string => implode(',', array_map(fn (string $cell): string => '"'.str_replace('"', '""', $cell).'"', $row)),
            [BannersTable::HEADINGS, ...$rows],
        ))."\n";

        return $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.content.banners.index'))
            ->post(route('admin.content.banners.import'), [
                'file' => UploadedFile::fake()->createWithContent('banners.csv', $csv),
            ]);
    }
}
