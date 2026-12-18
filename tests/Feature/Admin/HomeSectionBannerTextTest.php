<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Catalog\Models\Category;
use Florex\Content\Enums\HomeSectionType;
use Florex\Content\Models\Banner;
use Florex\Content\Models\HomeSection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/**
 * Each banner's own title, subtitle and button on the banner slider form:
 * prefilled, edited, given with a new upload, the button opening a picked
 * product or category or another page, and both clients showing them.
 */
class HomeSectionBannerTextTest extends AdminTestCase
{
    private HomeSection $section;

    private Banner $banner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(ImageStore::DISK);
        $this->section = HomeSection::query()->create([
            'type' => HomeSectionType::HeroSlider, 'title' => 'Spring', 'subtitle' => 'Section line',
            'config' => ['seconds_per_slide' => 5], 'sort_order' => 0, 'is_active' => true,
        ]);
        $this->banner = Banner::query()->create([
            'home_section_id' => $this->section->id, 'image' => 'uploads/banners/one.jpg', 'sort_order' => 0,
            'title' => 'Old title', 'subtitle' => 'Fresh tulips daily', 'cta_text' => 'Shop now', 'cta_link' => '/shop',
        ]);
    }

    public function test_the_saved_text_shows_prefilled_on_edit(): void
    {
        $this->edit()
            ->assertSee('name="banner_text['.$this->banner->id.'][subtitle]" value="Fresh tulips daily"', false)
            ->assertSee('value="Shop now"', false)
            ->assertSee('value="/shop"', false)
            ->assertSee('<option value="other" selected>', false);
    }

    public function test_the_text_is_edited_and_both_clients_show_it(): void
    {
        $this->save([$this->banner->id => $this->text(['subtitle' => 'Roses for Diwali', 'cta_text' => 'Order roses', 'cta_link' => '/category/roses'])])
            ->assertSessionHasNoErrors();

        $this->banner->refresh();
        $this->assertSame(['New title', 'Roses for Diwali', 'Order roses', '/category/roses'],
            [$this->banner->title, $this->banner->subtitle, $this->banner->cta_text, $this->banner->cta_link]);

        $this->get(route('home'))->assertOk()->assertSee('Roses for Diwali')->assertSee('href="/category/roses"', false)->assertSee('Order roses');

        $slide = collect($this->getJson('/api/v1/content/home')->json('data'))->firstWhere('type', 'hero_slider')['items'][0];
        $this->assertSame(['Roses for Diwali', 'Order roses', '/category/roses'], [$slide['subtitle'], $slide['cta_text'], $slide['cta_link']]);
    }

    public function test_empty_text_falls_back_to_the_section(): void
    {
        $this->save([$this->banner->id => ['title' => '', 'subtitle' => '', 'cta_text' => '', 'link_to' => 'other', 'cta_link' => '']])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->banner->refresh()->subtitle);
        $this->get(route('home'))->assertSee('Section line')->assertDontSee('Shop now');
    }

    public function test_a_new_upload_is_saved_with_its_text(): void
    {
        $this->save([$this->banner->id => $this->text()], [$this->text(['title' => 'Second', 'cta_text' => 'See all', 'cta_link' => 'https://example.com/a'])],
            ['two.jpg'])->assertSessionHasNoErrors();

        $added = $this->section->banners()->orderBy('sort_order')->get()->last();
        $this->assertSame(['Second', 'See all', 'https://example.com/a', 1], [$added->title, $added->cta_text, $added->cta_link, $added->sort_order]);
    }

    public function test_a_picked_product_saves_its_page_and_is_picked_on_edit(): void
    {
        $product = $this->product();

        $this->save([$this->banner->id => $this->text(['cta_text' => 'Buy', 'link_to' => 'product', 'product_id' => $product->id, 'cta_link' => 'javascript:x'])])
            ->assertSessionHasNoErrors();

        $this->assertSame('/product/'.$product->slug, $this->banner->refresh()->cta_link);
        $this->edit()
            ->assertSee('<option value="product" selected>', false)
            ->assertSee('name="banner_text['.$this->banner->id.'][product_id]" value="'.$product->id.'"', false)
            ->assertSee('value="Red Roses Bunch (FLO-ROSE-010)"', false);
    }

    public function test_a_picked_category_saves_its_page(): void
    {
        $category = Category::factory()->create(['name' => 'Lilies']);

        $this->save([$this->banner->id => $this->text(['cta_text' => 'Lilies', 'link_to' => 'category', 'category_id' => $category->id])])
            ->assertSessionHasNoErrors();

        $this->assertSame('/category/'.$category->slug, $this->banner->refresh()->cta_link);
    }

    public function test_an_unknown_product_is_refused(): void
    {
        $key = "banner_text.{$this->banner->id}.product_id";

        $this->save([$this->banner->id => $this->text(['link_to' => 'product', 'product_id' => 999999])])
            ->assertSessionHasErrors([$key => 'That product no longer exists. Choose another.']);
    }

    public function test_the_product_search_finds_by_name_or_sku_for_editors_only(): void
    {
        $this->product('FLO-ROSE-010', 'Red Roses Bunch');
        $this->product('FLO-LILY-001', 'White Lilies');
        $url = route('admin.content.home.link-targets', ['type' => 'product', 'q' => 'LILY']);

        $this->asEditor()->getJson($url)->assertOk()->assertJsonCount(1)->assertJsonPath('0.label', 'White Lilies (FLO-LILY-001)');
        $this->asEditor()->getJson(route('admin.content.home.link-targets', ['type' => 'product', 'q' => 'Roses']))->assertJsonPath('0.label', 'Red Roses Bunch (FLO-ROSE-010)');
        $this->asEditor()->getJson(route('admin.content.home.link-targets', ['type' => 'nope']))->assertNotFound();
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')->getJson($url)->assertForbidden();
    }

    public function test_a_javascript_link_is_refused(): void
    {
        $this->save([$this->banner->id => $this->text(['cta_link' => 'javascript:alert(1)'])])
            ->assertSessionHasErrors("banner_text.{$this->banner->id}.cta_link");

        $this->assertSame('/shop', $this->banner->refresh()->cta_link);
    }

    public function test_button_text_and_destination_go_together(): void
    {
        $id = $this->banner->id;

        $this->save([$id => $this->text(['cta_link' => ''])])
            ->assertSessionHasErrors(["banner_text.{$id}.cta_link" => 'Enter where the button goes, e.g. /shop.']);
        $this->save([$id => $this->text(['cta_text' => ''])])
            ->assertSessionHasErrors(["banner_text.{$id}.cta_text" => 'Enter the button text, or clear where it goes.']);
        $this->save([$id => $this->text(['link_to' => 'product', 'cta_link' => ''])])
            ->assertSessionHasErrors(["banner_text.{$id}.product_id" => 'Choose the product the button opens.']);
        $this->save([], [$this->text(['cta_text' => ''])], ['two.jpg'])
            ->assertSessionHasErrors(['new_banner_text.0.cta_text']);
    }

    public function test_typed_text_comes_back_after_a_failed_save_with_the_right_banner(): void
    {
        $this->save([$this->banner->id => $this->text(['subtitle' => 'Kept typing'])],
            [$this->text(['title' => 'New one', 'cta_link' => 'javascript:x'])], ['two.jpg'], true)
            ->assertOk()
            ->assertSee('name="banner_text['.$this->banner->id.'][subtitle]" value="Kept typing"', false)
            ->assertSee('name="new_banner_text[0][title]" value="New one"', false)
            ->assertSee('Please choose this banner again.')
            ->assertSee('id="nb-0-cta_link-error"', false)
            ->assertSee('Please choose this photo again.');
        $this->assertSame('Fresh tulips daily', $this->banner->refresh()->subtitle);
    }

    /**
     * @param  array<int, array<string, mixed>>  $texts  by banner id; the keys are also the banners kept
     * @param  array<int, array<string, mixed>>  $newTexts
     * @param  array<int, string>  $files
     */
    private function save(array $texts, array $newTexts = [], array $files = [], bool $follow = false): TestResponse
    {
        $editor = $this->asEditor()->from(route('admin.content.home.edit', $this->section));

        return ($follow ? $editor->followingRedirects() : $editor)
            ->patch(route('admin.content.home.update', $this->section), [
                'title' => 'Spring', 'subtitle' => 'Section line', 'is_active' => '1', 'config' => ['seconds_per_slide' => '5'],
                'banners' => ['', ...array_keys($texts === [] ? [$this->banner->id => 1] : $texts)],
                'banner_text' => $texts,
                'new_banner_text' => $newTexts,
                'banner_files' => array_map(fn (string $name) => UploadedFile::fake()->image($name, 1600, 600), $files),
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function text(array $overrides = []): array
    {
        return [...['title' => 'New title', 'subtitle' => 'Line', 'cta_text' => 'Shop now', 'link_to' => 'other', 'cta_link' => '/shop'], ...$overrides];
    }

    private function edit(): TestResponse
    {
        return $this->asEditor()->get(route('admin.content.home.edit', $this->section))->assertOk();
    }

    private function asEditor(): static
    {
        return $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin');
    }
}
