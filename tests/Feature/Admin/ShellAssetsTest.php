<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use PHPUnit\Framework\TestCase;

/**
 * Two fixes only a browser can really show, held in place at the source:
 * account pages that scrolled sideways on a phone, and the sidebar script that
 * stopped on pages with no active item.
 */
class ShellAssetsTest extends TestCase
{
    public function test_account_grids_may_shrink_below_their_content_on_a_phone(): void
    {
        $css = (string) file_get_contents(__DIR__.'/../../../resources/css/storefront/account.css');
        $phone = substr($css, (int) strpos($css, '@media(max-width:650px)'));

        foreach (['layout', 'cards', 'form-grid'] as $grid) {
            $this->assertStringContainsString(".account-{$grid}{grid-template-columns:minmax(0,1fr)}", $phone);
        }
    }

    public function test_the_sidebar_scrolls_only_to_an_active_item_that_exists(): void
    {
        $js = (string) file_get_contents(__DIR__.'/../../../public/admin/cuba/js/sidebar-menu.js');
        $this->assertMatchesRegularExpression('/if \(\$\("[^"]*a\.active"\)\.length && .*?\) \{\s+\$\("[^"]*"\)\.animate\(/', $js);

        $scss = (string) file_get_contents(__DIR__.'/../../../resources/scss/admin/_florex.scss');
        $this->assertMatchesRegularExpression('/li\.sidebar-list label\.badge \{\s+top: 50%;\s+right: 14px;/', $scss);
    }
}
