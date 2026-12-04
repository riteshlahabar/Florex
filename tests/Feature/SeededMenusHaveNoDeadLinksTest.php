<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Florex\Content\Actions\GetMenuWithItemsAction;
use Florex\Content\Enums\MenuLocation;
use Florex\Content\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "A fresh install renders identical to FLOREX.zip" includes its navigation
 * working. A seeded menu item pointing at a URL with no route is a 404 in the
 * main nav of a brand-new install - which is exactly what shipped: two menus
 * linked "Categories" to `/categories`, a page that was never specced.
 *
 * Each URL is **requested**, not merely matched against the route table. That
 * distinction is the whole test: `/categories` matched the `/{slug}` CMS
 * catch-all perfectly well and still 404'd, because no `categories` row exists
 * in `pages`. A route-matching version of this test passed with the dead link
 * in place and was discarded.
 *
 * A redirect counts as alive - the account links are auth-gated and 302 to
 * login for a guest, which is correct behaviour, not a dead link.
 *
 * If this fails for a route a storefront session has not written yet, that is a
 * true statement about the install being broken, not a false alarm: seed the
 * link in the same change as its route.
 */
class SeededMenusHaveNoDeadLinksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_seeded_menu_item_points_at_a_registered_route(): void
    {
        $items = MenuItem::query()->where('is_active', true)->get();

        $this->assertGreaterThan(0, $items->count(), 'The seeders should ship menu items.');

        $dead = [];

        foreach ($items as $item) {
            if (! $this->resolves($item->url)) {
                $dead[] = $item->label.' -> '.$item->url;
            }
        }

        $this->assertSame(
            [],
            $dead,
            "Seeded menu items point at URLs with no route:\n  ".implode("\n  ", $dead)
        );
    }

    public function test_every_menu_location_has_a_name_for_its_heading(): void
    {
        $action = app(GetMenuWithItemsAction::class);

        foreach (MenuLocation::cases() as $location) {
            $menu = $action->handle($location);

            $this->assertNotNull($menu, "No menu seeded for [{$location->value}].");
            $this->assertNotSame('', trim($menu->name), "Menu [{$location->value}] has no name.");
            $this->assertFalse($menu->isEmpty(), "Menu [{$location->value}] has no items.");
        }
    }

    public function test_the_footer_headings_come_from_the_database_not_from_code(): void
    {
        $names = [];

        foreach (MenuLocation::cases() as $location) {
            $names[$location->value] = app(GetMenuWithItemsAction::class)->handle($location)->name;
        }

        $this->assertSame('My Account', $names[MenuLocation::FooterAccount->value]);
        $this->assertSame('Explore', $names[MenuLocation::FooterExplore->value]);
        $this->assertSame('Customer Service', $names[MenuLocation::FooterService->value]);
    }

    /**
     * Alive means "does not 404". A 302 to login is alive; so is a 403.
     */
    private function resolves(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';

        return $this->get($path)->getStatusCode() !== 404;
    }
}
