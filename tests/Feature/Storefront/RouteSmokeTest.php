<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Catalog\Models\Category;
use Florex\Catalog\Models\Product;
use Florex\Content\Models\Page;
use Florex\Customers\Models\Address;
use Florex\Offers\Models\Offer;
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
 *
 * What counts as *missing*, and which route claims a given URL, is
 * `RouteResolutionTest`'s subject rather than this one's.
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
        'home', 'shop', 'categories', 'search', 'category', 'product',
        // Exercised in ReviewFormTest: a redirect to the form, never a page.
        'product.review',
        'offers', 'offer', 'cart', 'checkout',
        'login', 'login.verify', 'register',
        'account.dashboard', 'account.profile', 'account.addresses',
        'account.addresses.edit',
        'account.wishlist', 'account.orders.index', 'account.orders.show',
        'order.success',
        'faq', 'contact', 'page',
        // Exercised in PublicFilesAndLinksTest.
        'sitemap', 'robots', 'app-links.android', 'app-links.ios', 'marketing.unsubscribe',
        'product.question', 'product.report', 'delete-account', 'delete-account.start',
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
            '/categories',
            '/shop?sort=price_low&page=1',
            '/search',
            '/search?q=rose',
            '/category/'.$this->seededCategorySlug(),
            '/product/'.$this->seededProductSlug(),
            '/offers',
            '/offers/'.$this->seededOfferSlug(),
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
        $this->signIn();
        $this->get('/cart')->assertOk();
        $this->get('/checkout')->assertRedirect(route('cart'));
    }

    public function test_the_whole_account_area_sends_a_guest_to_sign_in(): void
    {
        $guarded = [
            '/cart',
            '/checkout',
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

        $this->get('/account')->assertOk()->assertSee('Welcome back, Asha');
        $this->get('/account/profile')->assertOk()->assertSee('My Profile');
        $this->get('/account/addresses')->assertOk()->assertSee('Saved Addresses');
        $this->get('/account/addresses/'.$this->savedAddressId().'/edit')
            ->assertOk()
            ->assertSee('Edit Home');
        $this->get('/account/wishlist')->assertOk()->assertSee('My Wishlist');
        $this->get('/account/orders')->assertOk()->assertSee('My Orders');
    }

    public function test_the_sign_in_screens_render_for_a_guest(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in with your mobile number')->assertSee(route('register'));

        $this->get('/register')->assertOk()->assertSee('Create your account')->assertSee('name="name"', false);
    }

    public function test_the_verify_screen_restarts_the_flow_without_a_number(): void
    {
        // Landing on step two without having given a number is not a usable
        // screen - there is no number to check a code against.
        $this->get('/login/verify')->assertRedirect(route('login'));

        $this->withSession(['florex.pending_sign_in' => ['phone' => '9876543210', 'mode' => 'login', 'details' => null, 'ask_details' => false]])
            ->get('/login/verify')
            ->assertOk()
            ->assertSee('9876543210');
    }

    public function test_a_signed_in_customer_is_sent_away_from_the_sign_in_screens(): void
    {
        $this->signIn();

        $this->get('/login')->assertRedirect(route('home'));
        $this->get('/login/verify')->assertRedirect(route('home'));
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

    /**
     * One saved address for the signed-in customer, so the edit screen has
     * something to render.
     */
    private function savedAddressId(): int
    {
        return Address::query()->create([
            'user_id' => auth()->id(),
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'is_default' => true,
        ])->id;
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
