<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Product;
use Florex\Content\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Which route claims a URL, and what counts as missing.
 *
 * Separated from `RouteSmokeTest` because it asks a different question. That
 * suite asks "does this page render"; this one asks "is this the route that
 * should have answered, and does a URL with nothing behind it say so".
 *
 * The `/{slug}` CMS catch-all makes both questions non-trivial: it matches
 * almost any single segment, so it can answer 200 for a URL that should have
 * reached a real screen, and it can answer 404 for a URL that should have
 * reached another route file's route. Status codes alone cannot tell those
 * apart, which is why two of these tests assert on the matched route rather
 * than on the response.
 */
class RouteResolutionTest extends StorefrontTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seedStorefront();
    }

    /**
     * The catch-all is registered last so it can never shadow a real route
     * above it. Asserting the status would not prove that: `/shop` with a
     * `shop` page row answers 200 either way. So a page row is created at a
     * slug that collides with a real route, and the real screen must still be
     * what renders.
     */
    public function test_the_cms_catch_all_never_shadows_a_route_above_it(): void
    {
        Page::query()->create([
            'slug' => 'shop',
            'title' => 'A CMS page that must never win',
            'body' => '<p>If you can read this, the catch-all has shadowed the shop.</p>',
            'is_published' => true,
        ]);

        $this->get('/shop')
            ->assertOk()
            ->assertSee('Shop All Flowers')
            ->assertDontSee('A CMS page that must never win');
    }

    /**
     * The other half of the shadowing problem, and the one that actually
     * shipped: "registered last" only protects routes in the same file. A
     * route file loaded *after* `routes/web.php` loses to the catch-all.
     * `routes/admin.php` is loaded from the `then:` callback in
     * `bootstrap/app.php`, so a bare `/admin` matched the CMS page controller
     * and 404'd as "no such page" with `admin.home` unreachable behind it.
     *
     * Asserted as "the catch-all does not claim it", not as "the admin panel
     * works" - what that route does is Phase 4's business, and this suite must
     * not go red when they change it.
     */
    public function test_the_catch_all_does_not_claim_a_reserved_top_level_segment(): void
    {
        $matched = Route::getRoutes()->match(Request::create('/admin', 'GET'));

        $this->assertNotSame(
            'page',
            $matched->getName(),
            'The CMS catch-all is swallowing /admin. Add the segment to its `where` exclusion.'
        );
    }

    public function test_a_missing_product_category_offer_or_page_is_a_404(): void
    {
        $this->get('/product/no-such-flower')->assertNotFound();
        $this->get('/category/no-such-category')->assertNotFound();
        $this->get('/offers/no-such-offer')->assertNotFound();
        $this->get('/no-such-page')->assertNotFound();
    }

    public function test_an_unpublished_page_is_a_404_rather_than_a_preview(): void
    {
        Page::query()->create([
            'slug' => 'draft-policy',
            'title' => 'Draft policy',
            'body' => '<p>Not ready for customers.</p>',
            'is_published' => false,
        ]);

        $this->get('/draft-policy')->assertNotFound();
    }

    public function test_an_inactive_product_is_a_404_rather_than_a_dead_page(): void
    {
        $product = Product::query()->where('is_active', true)->firstOrFail();
        $product->update(['is_active' => false]);

        $this->get('/product/'.$product->slug)->assertNotFound();
    }
}
