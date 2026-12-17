<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Support\Dates;
use App\Support\Images\ImageStore;
use Florex\Admin\Enums\AdminRole;
use Florex\Content\Models\Banner;
use Florex\Content\Models\Faq;
use Florex\Content\Models\Page;
use Florex\Content\Repositories\FaqRepository;
use Florex\Content\Repositories\PageRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Pages, FAQs and banners - each checked through what the storefront reads,
 * because every one of these is cached and an edit that does not clear its
 * cache looks, to the admin, like a save that did nothing.
 */
class ContentAdminTest extends AdminTestCase
{
    public function test_a_content_editor_can_publish_a_page_and_scripts_are_removed(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.pages.store'), [
                'title' => 'Care Guide',
                'body' => '<p>Trim stems.</p><script>steal()</script><a href="javascript:x()">x</a>',
                'is_published' => '1',
            ])
            ->assertRedirect(route('admin.content.pages.index'));

        $page = app(PageRepository::class)->findBySlug('care-guide');
        $this->assertNotNull($page);
        $this->assertStringContainsString('<p>Trim stems.</p>', (string) $page->body);
        $this->assertStringNotContainsString('script', (string) $page->body);

        $this->get('/care-guide')->assertOk()->assertSee('Trim stems.');
    }

    public function test_editing_a_page_clears_its_cached_copy_and_old_slug(): void
    {
        $page = Page::query()->create(['slug' => 'about', 'title' => 'About', 'body' => '<p>Old</p>', 'is_published' => true]);
        app(PageRepository::class)->findBySlug('about');

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->patch(route('admin.content.pages.update', $page), [
                'title' => 'About us', 'slug' => 'about-us', 'body' => '<p>New</p>', 'is_published' => '1',
            ]);

        $this->assertNull(app(PageRepository::class)->findBySlug('about'));
        $this->assertStringContainsString('New', (string) app(PageRepository::class)->findBySlug('about-us')?->body);
    }

    public function test_a_page_cannot_take_a_shop_address(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.pages.store'), ['title' => 'Cart', 'slug' => 'cart'])
            ->assertSessionHasErrors('slug');
    }

    public function test_the_seeded_contact_page_stays_editable(): void
    {
        $page = Page::query()->create(['slug' => 'contact', 'title' => 'Contact', 'is_published' => true]);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->patch(route('admin.content.pages.update', $page), ['title' => 'Contact us', 'slug' => 'contact', 'is_published' => '1'])
            ->assertSessionHasNoErrors();
    }

    public function test_saving_an_faq_clears_the_faq_cache(): void
    {
        app(FaqRepository::class)->groupedActive();

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.faqs.store'), [
                'category' => 'Delivery', 'question' => 'Do you deliver on Sundays?', 'answer' => 'Yes.', 'is_active' => '1',
            ])->assertSessionHasNoErrors();

        $this->assertSame(1, app(FaqRepository::class)->groupedActive()->flatten()->count());
        $this->assertSame(1, Faq::query()->count());
    }

    public function test_a_banner_link_cannot_run_script(): void
    {
        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.banners.store'), [
                'title' => 'Roses', 'image' => 'images/florex/pink-tulip.webp',
                'cta_text' => 'Shop', 'cta_link' => 'javascript:alert(1)',
            ])->assertSessionHasErrors('cta_link');

        $this->assertSame(0, Banner::query()->count());
    }

    public function test_a_banner_saves_with_a_schedule(): void
    {
        Storage::fake(ImageStore::DISK);

        $this->actingAs($this->admin(AdminRole::ContentEditor), 'admin')
            ->post(route('admin.content.banners.store'), [
                'title' => 'Roses', 'image_file' => UploadedFile::fake()->image('roses.jpg', 1600, 600),
                'cta_text' => 'Shop', 'cta_link' => '/shop', 'sort_order' => '1',
                'starts_at' => '01-02-2027 00:00', 'ends_at' => '15-02-2027 23:59', 'is_active' => '1',
            ])->assertSessionHasNoErrors();

        $this->assertSame('15-02-2027 23:59', Dates::dateTime(Banner::query()->firstOrFail()->ends_at));
    }

    public function test_content_screens_render_and_are_closed_to_operations(): void
    {
        $editor = $this->admin(AdminRole::ContentEditor);
        $page = Page::query()->create(['slug' => 'x', 'title' => 'X', 'is_published' => true]);

        foreach (['pages', 'faqs', 'banners'] as $screen) {
            $this->actingAs($editor, 'admin')->get(route("admin.content.{$screen}.index"))->assertOk();
            $this->actingAs($editor, 'admin')->get(route("admin.content.{$screen}.create"))->assertOk();
        }
        $this->actingAs($editor, 'admin')->get(route('admin.content.pages.edit', $page))->assertOk();

        $this->actingAs($this->admin(AdminRole::Operations), 'admin')
            ->get(route('admin.content.pages.index'))->assertForbidden();
    }
}
