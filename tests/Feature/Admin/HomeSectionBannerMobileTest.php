<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * Each banner's optional mobile image on the banner slider form: uploaded on
 * a saved or a new banner, replaced, removed, refused when not an image, and
 * shown by both clients.
 */
class HomeSectionBannerMobileTest extends AdminTestCase
{
    private HomeSection $section;

    private Banner $banner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->section = HomeSection::query()->create([
            'type' => HomeSectionType::HeroSlider, 'title' => 'Spring', 'config' => ['seconds_per_slide' => 5], 'sort_order' => 0, 'is_active' => true,
        ]);
        $this->banner = Banner::query()->create(['home_section_id' => $this->section->id, 'image' => 'uploads/banners/one.jpg', 'sort_order' => 0]);
    }

    public function test_the_form_has_a_mobile_image_input_on_each_card(): void
    {
        $this->asEditor()->get(route('admin.content.home.edit', $this->section))->assertOk()
            ->assertSee('name="banner_text['.$this->banner->id.'][mobile_image]"', false)
            ->assertSee('name="new_banner_text[__i__][mobile_image]"', false)
            ->assertSee('Mobile image (optional)')
            ->assertSee('Portrait, best at 800 × 1000 px.')
            ->assertDontSee('Remove mobile image');
    }

    public function test_a_mobile_image_is_uploaded_on_a_saved_banner_and_both_clients_show_it(): void
    {
        $this->save([$this->banner->id => ['mobile_image' => $this->image('phone.jpg')]])->assertSessionHasNoErrors();

        $mobile = $this->banner->refresh()->mobile_image;
        $this->assertStringStartsWith('uploads/banners/', $mobile);
        Storage::disk(ImageStore::DISK)->assertExists($this->diskPath($mobile));

        $this->get(route('home'))->assertOk()->assertSee('<source media="(max-width: 767px)" srcset="'.asset($mobile).'">', false);
        $slide = collect($this->getJson('/api/v1/content/home')->json('data'))->firstWhere('type', 'hero_slider')['items'][0];
        $this->assertSame(asset($mobile), $slide['mobile_image']);

        $this->asEditor()->get(route('admin.content.home.edit', $this->section))
            ->assertSee('src="'.asset($mobile).'"', false)->assertSee('Remove mobile image');
    }

    public function test_a_new_banner_is_saved_with_its_own_mobile_image_in_order(): void
    {
        $this->save([$this->banner->id => []], [[], ['mobile_image' => $this->image('phone.jpg')]], ['two.jpg', 'three.jpg'])
            ->assertSessionHasNoErrors();

        $banners = $this->section->banners()->orderBy('sort_order')->get();
        $this->assertCount(3, $banners);
        $this->assertNull($banners[1]->mobile_image);
        $this->assertStringStartsWith('uploads/banners/', $banners[2]->mobile_image);
        $this->assertNull($banners[0]->mobile_image);
    }

    public function test_replacing_and_removing_delete_the_old_file(): void
    {
        $this->save([$this->banner->id => ['mobile_image' => $this->image('first.jpg')]])->assertSessionHasNoErrors();
        $first = $this->banner->refresh()->mobile_image;

        $this->save([$this->banner->id => ['mobile_image' => $this->image('second.jpg')]])->assertSessionHasNoErrors();
        $second = $this->banner->refresh()->mobile_image;
        $this->assertNotSame($first, $second);
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($first));

        $this->save([$this->banner->id => []])->assertSessionHasNoErrors();
        $this->assertSame($second, $this->banner->refresh()->mobile_image, 'Saving without a choice keeps it.');

        $this->save([$this->banner->id => ['remove_mobile_image' => '1']])->assertSessionHasNoErrors();
        $this->assertNull($this->banner->refresh()->mobile_image);
        Storage::disk(ImageStore::DISK)->assertMissing($this->diskPath($second));
        $this->get(route('home'))->assertDontSee('media="(max-width: 767px)"', false);
    }

    public function test_a_wrong_file_type_is_refused_and_the_card_asks_for_it_again(): void
    {
        $pdf = UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf');

        $this->save([$this->banner->id => ['mobile_image' => $pdf]])
            ->assertSessionHasErrors(["banner_text.{$this->banner->id}.mobile_image" => 'The mobile image must be an image file.']);
        $this->save([], [['mobile_image' => $pdf]], ['two.jpg'])
            ->assertSessionHasErrors(['new_banner_text.0.mobile_image' => 'The mobile image must be an image file.']);

        $this->assertNull($this->banner->refresh()->mobile_image);
        $this->assertSame(1, $this->section->banners()->count());

        $this->save([], [['title' => 'Kept', 'mobile_image' => $this->image('ok.jpg')]], ['two.jpg', 'bad.pdf'], true)
            ->assertOk()
            ->assertSee('name="new_banner_text[0][title]" value="Kept"', false)
            ->assertSee('Please choose this mobile image again.');
    }

    public function test_a_mobile_image_without_its_banner_image_is_refused(): void
    {
        $this->save([], [['mobile_image' => $this->image('phone.jpg')]])
            ->assertSessionHasErrors(['new_banner_text.0.mobile_image' => 'Choose this banner\'s image too, or clear the mobile image.']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $saved  by banner id; the keys are also the banners kept
     * @param  array<int, array<string, mixed>>  $new
     * @param  array<int, string>  $files
     */
    private function save(array $saved, array $new = [], array $files = [], bool $follow = false): TestResponse
    {
        $text = ['title' => '', 'subtitle' => '', 'cta_text' => '', 'link_to' => 'other', 'cta_link' => ''];
        $editor = $this->asEditor()->from(route('admin.content.home.edit', $this->section));

        return ($follow ? $editor->followingRedirects() : $editor)
            ->patch(route('admin.content.home.update', $this->section), [
                'title' => 'Spring', 'is_active' => '1', 'config' => ['seconds_per_slide' => '5'],
                'banners' => ['', ...array_keys($saved === [] ? [$this->banner->id => 1] : $saved)],
                'banner_text' => array_map(fn (array $entry): array => [...$text, ...$entry], $saved),
                'new_banner_text' => array_map(fn (array $entry): array => [...$text, ...$entry], $new),
                'banner_files' => array_map(
                    fn (string $name) => str_ends_with($name, '.pdf') ? UploadedFile::fake()->create($name, 10, 'application/pdf') : $this->image($name),
                    $files,
                ),
            ]);
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->image($name, 800, 1000);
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
