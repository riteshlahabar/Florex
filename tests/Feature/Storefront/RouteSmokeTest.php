<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Content\Models\Page;
use Florex\Offers\Models\Offer;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * Does a fresh install's storefront actually render?
 *
 * This is the one suite that runs the real seeders, because its subject *is*
 * the seeded install: "renders identical to FLOREX.zip on a fresh install" is
 * a claim about what the seeded rows produce, and a page that renders from
 * fixtures but not from the seed data is still a broken install.
 *
 * Slugs are read back out of the database rather than hard-coded, so renaming
 * a seeded product is not a test failure - a product page that stops
 * rendering is.
 *
 * `test_every_web_get_route_is_covered_by_this_suite` is the completeness
 * guard: a new GET route added without a smoke case fails here rather than
 * shipping unexercised.
 */
class RouteSmokeTest extends StorefrontTestCase
{
    /**
     * Every GET route this suite exercises, by route name. Keep in step with
     * the test methods below - the completeness test compares this against the
     * router.
     *
     * @var array<int, string>
     */
    private const COVERED_GET_ROUTES = [
        'home', 'shop', 'search', 'category', 'product',
        'offers', 'offer', 'cart', 'checkout',
        'login', 'login.verify', 'register',
        'account.dashboard', 'account.profile', 'account.addresses',
        'account.wishlist', 'account.orders.index', 'account.orders.show',
        'order.success',
        'faq', 'contact', 'page',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedStorefront();
    }

    public function test_the_public_pages_all_render(): void
    {
        $paths = [
            '/',
            '/shop',
            '/shop?sort=price_low&page=1',
            '/search',
            '/search?q=rose',
            '/category/'.$this->seededCategorySlug(),
            '/product/'.$this->seededProductSlug(),
            '/offers',
            '/offers/'.$this->seededOfferSlug(),
            '/cart',
            '/faq',
            '/contact',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_every_published_cms_page_renders_through_the_catch_all(): void
    {
        $slugs = Page::query()->where('is_published', true)->pluck('slug');

        $this->assertGreaterThan(0, $slugs->count(), 'The seeders should ship published pages.');

        foreach ($slugs as $slug) {
            $this->get('/'.$slug)->assertOk();
        }
    }

    /**
     * The CMS catch-all is registered last so it can never shadow a real
     * route. Asserting the status alone would not prove that: `/shop` with a
     * `shop` page row would answer 200 either way. So a page row is created
     * at a slug that collides with a real route, and the real screen must
     * still be what renders.
     */
    public function test_the_cms_catch_all_never_shadows_a_real_route(): void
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
     * shipped: a route file loaded *after* routes/web.php loses to the
     * catch-all. routes/admin.php is loaded from the `then:` callback in
     * bootstrap/app.php, so a bare `/admin` matched the CMS route and 404'd
     * as "no such page" with `admin.home` unreachable behind it.
     *
     * Asserted as "the catch-all does not claim it", not as "the admin panel
     * works" - what that route does is Phase 4's business, and this suite
     * must not go red when they change it.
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

    public function test_the_product_page_answers_the_pin_check_on_both_branches(): void
    {
        $slug = $this->seededProductSlug();

        // Business rule 2: only admin-configured Nashik PIN codes are
        // serviceable, and the answer shows on the product page as well as at
        // checkout. Both branches must render, not just the happy one.
        $this->get('/product/'.$slug.'?pincode=422001')->assertOk();
        $this->get('/product/'.$slug.'?pincode=400001')->assertOk();
    }

    public function test_checkout_redirects_to_the_cart_when_there_is_nothing_to_check_out(): void
    {
        $this->get('/checkout')->assertRedirect(route('cart'));
    }

    public function test_the_whole_account_area_sends_a_guest_to_sign_in(): void
    {
        $guarded = [
            '/account',
            '/account/profile',
            '/account/addresses',
            '/account/wishlist',
            '/account/orders',
            '/account/orders/FX10248',
            '/order/FX10248/success',
        ];

        foreach ($guarded as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_the_account_area_renders_for_a_signed_in_customer(): void
    {
        $this->signIn(['name' => 'Asha Kulkarni']);

        $this->get('/account')->assertOk()->assertSee('Welcome, Asha Kulkarni');
        $this->get('/account/profile')->assertOk()->assertSee('My Profile');
        $this->get('/account/addresses')->assertOk()->assertSee('Saved Addresses');
        $this->get('/account/wishlist')->assertOk()->assertSee('My Wishlist');
        $this->get('/account/orders')->assertOk()->assertSee('My Orders');
    }

    public function test_the_sign_in_screens_render_for_a_guest(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in to FLOREX');

        // The prototype's separate registration screen is merged into this flow.
        $this->get('/register')->assertRedirect('/login');
    }

    public function test_the_verify_screen_restarts_the_flow_without_a_number(): void
    {
        // Landing on step two without having given a number is not a usable
        // screen - Firebase has nothing to verify against.
        $this->get('/login/verify')->assertRedirect(route('login'));

        $this->withSession(['florex.otp_phone' => '9822001100'])
            ->get('/login/verify')
            ->assertOk()
            ->assertSee('9822001100');
    }

    public function test_a_signed_in_customer_is_sent_away_from_the_sign_in_screens(): void
    {
        $this->signIn();

        $this->get('/login')->assertRedirect(route('home'));
        $this->get('/login/verify')->assertRedirect(route('home'));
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

    /**
     * The completeness guard. Every GET route on the storefront must appear in
     * COVERED_GET_ROUTES, so a route added without a smoke case fails here
     * instead of shipping unexercised.
     */
    public function test_every_web_get_route_is_covered_by_this_suite(): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => in_array('GET', $route->methods(), true))
            ->filter(fn (RoutingRoute $route): bool => $this->isStorefrontRoute($route))
            ->map(fn (RoutingRoute $route): ?string => $route->getName())
            ->filter()
            ->values()
            ->sort()
            ->all();

        $uncovered = array_values(array_diff($registered, self::COVERED_GET_ROUTES));

        $this->assertSame(
            [],
            $uncovered,
            "Storefront GET routes with no smoke case:\n  ".implode("\n  ", $uncovered)
        );

        // And the other way: a name left behind by a deleted route.
        $stale = array_values(array_diff(self::COVERED_GET_ROUTES, $registered));

        $this->assertSame(
            [],
            $stale,
            "COVERED_GET_ROUTES names routes that no longer exist:\n  ".implode("\n  ", $stale)
        );
    }

    /**
     * A storefront route is one handled by a Web controller, plus the handful
     * of closure and redirect routes `routes/web.php` declares itself. The API
     * and the health check are not this suite's business.
     */
    private function isStorefrontRoute(RoutingRoute $route): bool
    {
        if (str_starts_with((string) $route->uri(), 'api/')) {
            return false;
        }

        if (in_array($route->getName(), ['register'], true)) {
            return true;
        }

        return str_contains($route->getActionName(), '\Http\Controllers\Web\\');
    }

    private function seededCategorySlug(): string
    {
        return (string) Category::query()->where('is_active', true)->firstOrFail()->slug;
    }

    private function seededProductSlug(): string
    {
        return (string) Product::query()->where('is_active', true)->firstOrFail()->slug;
    }

    private function seededOfferSlug(): string
    {
        return (string) Offer::query()->where('is_active', true)->firstOrFail()->slug;
    }
}
