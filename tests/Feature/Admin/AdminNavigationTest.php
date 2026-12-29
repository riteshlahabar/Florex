<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Florex\Admin\Data\NavItem;
use Florex\Admin\Data\NavSection;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Enums\AdminRole;
use Florex\Admin\Support\AdminNavigation;
use Florex\Catalog\Models\Colour;
use Illuminate\Support\Facades\Route;

/**
 * The sidebar.
 *
 * Built from `config/admin-nav.php` rather than written in Blade, so that an
 * ability check lives on the route and nowhere else. These tests are what make
 * that safe, because a data-driven menu has two failure modes a hand-written
 * one does not: a route name that does not exist, and an item that outlives the
 * ability it was gated on.
 */
class AdminNavigationTest extends AdminTestCase
{
    /**
     * AdminNavigation *skips* an item whose route is not registered, so the
     * config can name next week's screen without taking the panel down with a
     * RouteNotFoundException. That tolerance is exactly what would let a typo
     * sit in the file for months, silently hiding a screen that exists - so the
     * typo is caught here instead.
     */
    public function test_every_route_named_in_the_config_exists(): void
    {
        $missing = [];

        foreach (config('admin-nav') as $section) {
            foreach ($section['items'] as $item) {
                if (! Route::has($item['route'])) {
                    $missing[] = $item['label'].' -> '.$item['route'];
                }
            }
        }

        $this->assertSame([], $missing,
            "config/admin-nav.php names routes that are not registered. AdminNavigation\n"
            ."skips these silently, so the screen is simply missing from the sidebar:\n  "
            .implode("\n  ", $missing)
        );
    }

    public function test_every_item_names_an_ability_the_middleware_recognises(): void
    {
        $unknown = [];

        foreach (config('admin-nav') as $section) {
            foreach ($section['items'] as $item) {
                if (AdminAbility::tryFrom((string) $item['ability']) === null) {
                    $unknown[] = $item['label'].' -> '.$item['ability'];
                }
            }
        }

        // An unknown ability string fails closed in EnsureAdminCan, so an
        // item carrying one would be rendered for nobody - a link that is
        // always absent, with no error to say why.
        $this->assertSame([], $unknown, implode("\n  ", $unknown));
    }

    public function test_an_admin_sees_only_the_sections_their_role_can_reach(): void
    {
        $labels = $this->sectionLabels(AdminRole::Operations);

        // Operations: orders, stock and delivery, and the reports on them.
        $this->assertContains('Orders', $labels);
        $this->assertContains('Delivery', $labels);
        $this->assertContains('Catalogue', $labels);
        $this->actingAs($this->admin(AdminRole::Operations), 'admin')->get(route('admin.catalog.products.index'))->assertForbidden();
        $this->get(route('admin.catalog.stock.index'))->assertOk();
        $this->assertNotContains('Content', $labels);

        // A content editor has exactly one ability, so the Content section
        // is the whole of their sidebar - no orders, no catalogue, no prices.
        $this->assertSame(['Content'], $this->sectionLabels(AdminRole::ContentEditor));
    }

    /**
     * A section with nothing in it is dropped rather than rendered as a
     * heading with no links under it, which reads as a broken panel instead of
     * as a boundary.
     */
    public function test_a_section_with_no_visible_items_is_not_rendered(): void
    {
        // Operations holds four abilities and so sees some sections and not
        // others - the role that actually exercises the dropping. Asserted
        // against a role with no sections at all the loop would run zero times
        // and prove nothing, which PHPUnit reports as a risky test.
        $sections = app(AdminNavigation::class)->sections($this->admin(AdminRole::Operations));

        $this->assertNotSame([], $sections);

        foreach ($sections as $section) {
            $this->assertNotSame([], $section->items, 'Section ['.($section->label ?? 'unlabelled').'] is empty.');
        }
    }

    public function test_the_dashboard_badge_is_hidden_at_zero_and_counts_new_orders(): void
    {
        $sections = app(AdminNavigation::class)->sections($this->admin(AdminRole::Manager));
        $queue = $this->item($sections, 'Dashboard');

        // A permanent 0 trains staff to ignore the one number that matters.
        $this->assertSame(0, $queue->badge);
        $this->assertFalse($queue->showsBadge());

        $this->queuedOrder();

        $sections = app(AdminNavigation::class)->sections($this->admin(AdminRole::Manager));
        $queue = $this->item($sections, 'Dashboard');

        $this->assertSame(1, $queue->badge);
        $this->assertTrue($queue->showsBadge());
    }

    /**
     * The chrome is Cuba's own master layout: page-wrapper, page header and
     * the sidebar-wrapper menu, each item drawing its icon from Cuba's sprite.
     */
    public function test_the_chrome_is_cubas_layout_with_sprite_icons(): void
    {
        $page = $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->get(route('admin.catalog.colours.index'))
            ->assertOk()
            ->assertSee('class="page-wrapper compact-wrapper"', false)
            ->assertSee('class="page-header"', false)
            ->assertSee('class="sidebar-wrapper"', false)
            ->assertSee(asset('admin/cuba/svg/icon-sprite.svg#stroke-ui-kits'), false)
            ->assertSee(asset('admin/cuba/js/sidebar-menu.js'), false);

        $this->assertMatchesRegularExpression('#class="sidebar-link sidebar-title link-nav active"\s+href="'.preg_quote(route('admin.catalog.colours.index'), '#').'"#', $page->getContent());
    }

    public function test_every_configured_item_names_an_icon_in_the_sprite(): void
    {
        $sprite = (string) file_get_contents(public_path('admin/cuba/svg/icon-sprite.svg'));

        foreach (config('admin-nav') as $section) {
            foreach ($section['items'] as $item) {
                $this->assertArrayHasKey('icon', $item, $item['label'].' has no icon');
                $this->assertStringContainsString('id="stroke-'.$item['icon'].'"', $sprite, $item['label'].' names a missing icon');
            }
        }
    }

    /**
     * The sidebar is rendered by a view composer on the layout, not passed by
     * each controller - so a screen nobody remembered to wire still has
     * navigation. Checked on a screen the chrome knows nothing about.
     */
    public function test_the_sidebar_renders_on_a_screen_that_passes_it_nothing(): void
    {
        Colour::factory()->create(['name' => 'Marigold Yellow']);

        $this->actingAs($this->admin(AdminRole::Manager), 'admin')
            ->get(route('admin.catalog.colours.index'))
            ->assertOk()
            ->assertSee('Catalogue')
            ->assertSee('All orders')
            ->assertDontSee('Confirmation queue')
            ->assertSee(route('admin.delivery.slots'));
    }

    /**
     * @param  array<int, NavSection>  $sections
     */
    private function item(array $sections, string $label): NavItem
    {
        foreach ($sections as $section) {
            foreach ($section->items as $item) {
                if ($item->label === $label) {
                    return $item;
                }
            }
        }

        $this->fail("No sidebar item labelled [{$label}].");
    }

    /**
     * @return array<int, string>
     */
    private function sectionLabels(AdminRole $role): array
    {
        return array_values(array_filter(array_map(
            fn (NavSection $section): ?string => $section->label,
            app(AdminNavigation::class)->sections($this->admin($role))
        )));
    }
}
