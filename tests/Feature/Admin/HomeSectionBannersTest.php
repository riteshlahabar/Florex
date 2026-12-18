<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Actions\SyncSectionBannersAction;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * Banners are uploaded inside the banner slider section's own form: several
 * at once, removed, reordered, at most SyncSectionBannersAction::MAX, with the
 * seconds each one shows. There is no Banners screen any more.
 */
class HomeSectionBannersTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
    }

    public function test_several_banners_are_uploaded_at_once_in_the_order_chosen(): void
    {
        $this->addSlider(['a.jpg', 'b.jpg', 'c.jpg'])->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.content.home.index'));

        $section = HomeSection::query()->sole();
        $banners = $section->banners;

        $this->assertSame('Spring', $section->title);
        $this->assertSame(7, $section->config['seconds_per_slide']);
        $this->assertCount(3, $banners);
        $this->assertSame([0, 1, 2], $banners->pluck('sort_order')->all());
        foreach ($banners as $banner) {
            $this->assertStringStartsWith('uploads/banners/', $banner->image);
            Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($banner->image));
        }
    }

    public function test_a_new_slider_needs_at_least_one_banner(): void
    {
        $this->addSlider([])->assertSessionHasErrors(['banner_files' => 'Upload at least one banner.']);

        $this->assertSame(0, HomeSection::query()->count());
    }

    public function test_more_than_the_cap_is_refused_with_its_own_message_and_nothing_is_stored(): void
    {
        $files = array_map(fn (int $i): string => "b{$i}.jpg", range(1, SyncSectionBannersAction::MAX + 1));

        $this->addSlider($files)
            ->assertSessionHasErrors(['banner_files' => SyncSectionBannersAction::tooMany()])
            ->assertSessionHas('photos_again', ['banner_files']);

        $this->assertSame(0, Banner::query()->count());
        $this->assertSame([], Storage::disk(ImageStore::DISK)->allFiles());
    }

    public function test_kept_and_new_banners_together_cannot_pass_the_cap(): void
    {
        $section = $this->sliderWith(SyncSectionBannersAction::MAX);

        $this->update($section, $section->banners->pluck('id')->all(), ['extra.jpg'])
            ->assertSessionHasErrors(['banner_files' => SyncSectionBannersAction::tooMany()]);

        $this->assertSame(SyncSectionBannersAction::MAX, $section->banners()->count());
    }

    public function test_a_non_image_banner_is_refused(): void
    {
        $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'hero_slider', 'config' => ['seconds_per_slide' => '5'],
            'banner_files' => [UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')],
        ])->assertSessionHasErrors(['banner_files.0' => 'Each banner must be an image file.']);
    }

    public function test_removing_a_banner_deletes_its_file(): void
    {
        $section = $this->sliderWith(2);
        [$keep, $drop] = $section->banners->all();

        $this->update($section, [$keep->id], [])->assertSessionHasNoErrors();

        $this->assertSame([$keep->id], $section->banners()->pluck('id')->all());
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($drop->image));
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($keep->image));
    }

    public function test_banners_are_reordered_and_new_ones_go_after_them(): void
    {
        $section = $this->sliderWith(2);
        [$first, $second] = $section->banners->all();

        $this->update($section, [$second->id, $first->id], ['new.jpg'])->assertSessionHasNoErrors();

        $ids = $section->banners()->pluck('id')->all();
        $this->assertSame([$second->id, $first->id], array_slice($ids, 0, 2));
        $this->assertCount(3, $ids);
    }

    public function test_another_sections_banner_id_is_ignored(): void
    {
        $mine = $this->sliderWith(1);
        $theirs = $this->sliderWith(1, 'Other');
        $foreign = $theirs->banners->first();

        $this->update($mine, [$mine->banners->first()->id, $foreign->id], [])->assertSessionHasNoErrors();

        $this->assertSame($theirs->id, $foreign->refresh()->home_section_id);
        $this->assertSame(1, $mine->banners()->count());
    }

    public function test_seconds_per_slide_must_be_between_2_and_30(): void
    {
        foreach ([
            '1' => 'Seconds per slide must be at least 2.', '31' => 'Seconds per slide can be at most 30.',
            '' => 'Enter how many seconds each banner shows.', 'x' => 'Seconds per slide must be a whole number.',
        ] as $value => $message) {
            $this->asEditor()->post(route('admin.content.home.store'), [
                'type' => 'hero_slider', 'config' => ['seconds_per_slide' => $value],
                'banner_files' => [UploadedFile::fake()->image('a.jpg', 1600, 600)],
            ])->assertSessionHasErrors(['config.seconds_per_slide' => $message]);
        }

        $this->assertSame(0, HomeSection::query()->count());
    }

    public function test_the_form_has_the_uploader_and_seconds_but_no_picker_or_order_field(): void
    {
        $section = $this->sliderWith(2);

        $this->asEditor()->get(route('admin.content.home.edit', $section))->assertOk()
            ->assertSee('name="banner_files[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('data-banner-move', false)
            ->assertSee('name="banners[]"', false)
            ->assertSee('name="config[seconds_per_slide]"', false)
            ->assertSee('admin/js/home-banners.js', false)
            ->assertDontSee('name="sort_order"', false)
            ->assertDontSee('config[banner_ids]', false);

        $this->asEditor()->get(route('admin.content.home.create', ['type' => 'cta_strip']))->assertOk()
            ->assertDontSee('name="sort_order"', false)
            ->assertDontSee('banner_files', false);
    }

    public function test_every_section_form_lays_its_fields_out_in_two_columns(): void
    {
        foreach (HomeSectionType::cases() as $type) {
            $html = (string) $this->asEditor()->get(route('admin.content.home.create', ['type' => $type->value]))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('/class="col-md-6"[^>]*>\s*<label class="form-label" for="title"/', $html, $type->value);
            $this->assertMatchesRegularExpression('/class="col-md-6"[^>]*>\s*<label class="form-label" for="subtitle"/', $html, $type->value);
        }
    }

    public function test_a_banner_file_another_record_uses_is_kept_when_its_section_is_deleted(): void
    {
        $section = $this->sliderWith(1);
        $shared = $section->banners->first()->image;
        Banner::query()->create(['home_section_id' => $this->sliderWith(1, 'Other')->id, 'image' => $shared, 'sort_order' => 5]);

        $this->asEditor()->delete(route('admin.content.home.destroy', $section))->assertSessionHasNoErrors();

        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($shared));
    }

    /**
     * @param  array<int, string>  $files
     */
    private function addSlider(array $files, string $title = 'Spring'): TestResponse
    {
        return $this->asEditor()->post(route('admin.content.home.store'), [
            'type' => 'hero_slider', 'title' => $title, 'subtitle' => 'Fresh tulips', 'is_active' => '1',
            'config' => ['seconds_per_slide' => '7'],
            'banner_files' => array_map(fn (string $name) => UploadedFile::fake()->image($name, 1600, 600), $files),
        ]);
    }

    private function sliderWith(int $count, string $title = 'Spring'): HomeSection
    {
        $this->addSlider(array_map(fn (int $i): string => "s{$i}.jpg", range(1, $count)), $title)->assertSessionHasNoErrors();

        return HomeSection::query()->where('title', $title)->latest('id')->firstOrFail();
    }

    /**
     * @param  array<int, int>  $keep
     * @param  array<int, string>  $files
     */
    private function update(HomeSection $section, array $keep, array $files): TestResponse
    {
        return $this->asEditor()->patch(route('admin.content.home.update', $section), [
            'title' => $section->title, 'is_active' => '1', 'config' => ['seconds_per_slide' => '5'],
            'banners' => ['', ...$keep],
            'banner_files' => array_map(fn (string $name) => UploadedFile::fake()->image($name, 1600, 600), $files),
        ]);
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
