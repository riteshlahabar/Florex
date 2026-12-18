<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

/**
 * Photos chosen on the Add product form, before any save, get the same remove
 * and move earlier / later controls as saved ones. The controls are drawn in
 * the browser (new-photos.js), so this holds the wiring in place.
 */
class NewPhotoControlsTest extends AdminTestCase
{
    public function test_the_add_product_page_loads_the_new_photo_controls(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.catalog.products.create'))
            ->assertOk()
            ->assertSee('admin/js/new-photos.js', false)
            ->assertSee('name="gallery_desktop_files[]" multiple', false)
            ->assertSee('data-previews', false);
    }

    public function test_the_previews_announce_themselves_and_get_remove_and_move(): void
    {
        $upload = (string) file_get_contents(public_path('admin/js/image-upload.js'));
        $controls = (string) file_get_contents(public_path('admin/js/new-photos.js'));

        $this->assertStringContainsString("new CustomEvent('photos:previewed'", $upload);
        $this->assertStringContainsString("addEventListener('photos:previewed'", $controls);
        foreach (["'Remove this photo'", "'Move earlier'", "'Move later'", 'input.files = transfer.files'] as $needle) {
            $this->assertStringContainsString($needle, $controls);
        }
    }
}
