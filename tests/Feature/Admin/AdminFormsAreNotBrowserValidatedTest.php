<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Every admin form carries `novalidate`, so a required field left empty is
 * answered by the Form Request's own message, inline, with the page scrolled
 * to it - never by one browser bubble at a time on some forms only.
 */
class AdminFormsAreNotBrowserValidatedTest extends AdminTestCase
{
    public function test_every_admin_form_tag_has_novalidate(): void
    {
        $missing = [];

        foreach ([resource_path('views/admin'), resource_path('views/components/admin')] as $folder) {
            /** @var SplFileInfo $file */
            foreach (File::allFiles($folder) as $file) {
                preg_match_all('/<form\b[^>]*>/s', $file->getContents(), $tags);

                foreach ($tags[0] as $tag) {
                    if (! str_contains($tag, 'novalidate')) {
                        $missing[] = $file->getRelativePathname();
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_the_categories_coupons_and_home_section_forms_render_it(): void
    {
        $admin = $this->admin();

        foreach (['admin.catalog.categories.create', 'admin.offers.coupons.create', 'admin.content.home.create'] as $route) {
            $this->actingAs($admin, 'admin')->get(route($route))->assertOk()->assertSee('<form novalidate', false);
        }
    }
}
