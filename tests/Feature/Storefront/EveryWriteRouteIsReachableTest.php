<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;

/**
 * Every storefront write route must be reachable from a page.
 *
 * This is the guard that was missing, and its absence hid the largest defect
 * in the phase. `POST /cart`, `PATCH /cart/{item}` and `POST /account/wishlist`
 * all existed - route, controller, Form Request, Action, and tests of each -
 * and **no view anywhere posted to them**. The product page listed its
 * variants with their prices as plain text and offered no way to choose one;
 * the cart printed "Qty 2" as text. A customer could not put a single flower
 * in their basket, so the cart was always empty, `/checkout` always redirected
 * away, and the whole order journey was unreachable while every test passed.
 *
 * The reason every test passed is worth stating plainly, because it is the
 * blind spot rather than an oversight: **a test that posts to a route proves
 * the route works, not that anyone can get there.** Every write test in this
 * suite calls `$this->post(route('cart.store'), ...)` directly. That is right
 * for testing validation and scoping, and it is blind by construction to a
 * missing form - the test *is* the missing form.
 *
 * So this test does not post anything. It reads the route table, reads the
 * views, and asserts the two agree - the mirror of
 * `RouteSmokeTest::test_every_web_get_route_is_covered_by_this_suite`, which
 * does the same for the read surface.
 *
 * `CartJourneyTest` is the other half: it drives the journey through the forms
 * this test proves exist.
 */
class EveryWriteRouteIsReachableTest extends StorefrontTestCase
{
    /**
     * Write routes with no form, and why that is correct.
     *
     * Nearly empty, and that is the point: `login.confirm` used to live here because
     * the Firebase script posted it rather than a Blade form. FLOREX issues
     * its own codes now, so both sign-in steps are ordinary forms a customer
     * submits - and nothing on the storefront writes without a view behind it.
     *
     * @var array<string, string>
     */
    private const DELIBERATELY_UNREACHABLE = [
        'marketing.unsubscribe.store' => 'storefront/unsubscribe.blade.php posts back to its own signed address',
    ];

    public function test_every_storefront_write_route_is_posted_to_by_a_view(): void
    {
        $markup = $this->allViewMarkup();
        $unreachable = [];

        foreach ($this->storefrontWriteRoutes() as $name => $uri) {
            if (isset(self::DELIBERATELY_UNREACHABLE[$name])) {
                continue;
            }

            // A form's action is built with route(), so the route *name* is
            // what appears in the Blade source.
            if (! str_contains($markup, "route('".$name."'")) {
                $unreachable[] = $name.'  ('.$uri.')';
            }
        }

        $this->assertSame(
            [],
            $unreachable,
            "These write routes exist but no view points at them, so a customer\n"
            ."cannot reach them. A test that posts to the route directly will not\n"
            ."catch this - the test is standing in for the missing form.\n\n  "
            .implode("\n  ", $unreachable)
        );
    }

    /**
     * The allow-list must not rot into a place where real gaps hide: every
     * name in it has to still be a registered write route.
     */
    public function test_the_deliberately_unreachable_list_is_still_accurate(): void
    {
        $registered = array_keys($this->storefrontWriteRoutes());

        /*
         | Stated as a difference rather than a loop over the list: the list is
         | empty today, and a foreach over nothing makes an assertion-free test
         | that proves nothing while still reporting green.
         */
        $this->assertSame(
            [],
            array_values(array_diff(array_keys(self::DELIBERATELY_UNREACHABLE), $registered)),
            'DELIBERATELY_UNREACHABLE names a route that no longer exists.'
        );
    }

    /**
     * Discovery guard: a route list or a view set that quietly shrinks makes
     * the test above pass over nothing.
     *
     * The first version asserted only that the concatenated markup was longer
     * than 20,000 characters, and it **passed while the view discovery was
     * broken**: PHP's `glob()` does not recurse, so `storefront/**` matched one
     * directory deep and never read `storefront/account/orders/*`. The total
     * length sailed past the threshold on the files it did find, and the guard
     * reported healthy discovery while missing two views - one of which holds
     * the cancel form, so the main test raised a false positive against it.
     *
     * A size threshold cannot see a partial match. Naming files that must be
     * present can, so that is what this does.
     */
    public function test_the_guard_found_both_the_routes_and_the_views(): void
    {
        $this->assertGreaterThanOrEqual(
            12,
            count($this->storefrontWriteRoutes()),
            'Expected to find the storefront write routes; the filter has stopped matching.'
        );

        $files = $this->storefrontViewFiles();

        $this->assertGreaterThanOrEqual(
            40,
            count($files),
            'Expected to read every storefront Blade file; discovery has stopped matching.'
        );

        // One from each nesting depth, so a non-recursive walk fails here
        // rather than producing a false positive in the test above.
        foreach ([
            'storefront/home.blade.php',
            'storefront/cart/index.blade.php',
            'storefront/account/orders/show.blade.php',
            'components/layouts/storefront.blade.php',
        ] as $expected) {
            $this->assertTrue(
                collect($files)->contains(fn (string $path): bool => str_ends_with(
                    str_replace('\\', '/', $path),
                    $expected
                )),
                "View discovery missed [{$expected}] - the walk is not reaching every depth."
            );
        }
    }

    /**
     * Write routes handled by a storefront Web controller, keyed by name.
     *
     * @return array<string, string>
     */
    private function storefrontWriteRoutes(): array
    {
        $writes = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            /** @var RoutingRoute $route */
            $methods = array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']);

            if ($methods === [] || ! str_contains($route->getActionName(), '\Http\Controllers\Web\\')) {
                continue;
            }

            $name = $route->getName();

            if ($name !== null) {
                $writes[$name] = implode('|', $methods).' /'.ltrim($route->uri(), '/');
            }
        }

        return $writes;
    }

    /**
     * Every storefront Blade file concatenated. Reading the source rather than
     * rendering is deliberate: a form on a page that only appears under some
     * condition still counts as reachable, and rendering every page in every
     * state is not something this guard should try to do.
     */
    private function allViewMarkup(): string
    {
        $markup = '';

        foreach ($this->storefrontViewFiles() as $file) {
            $markup .= (string) file_get_contents($file);
        }

        return $markup;
    }

    /**
     * Walked recursively rather than globbed. `glob()` does not support `**`,
     * so a pattern like `storefront/** /*.blade.php` silently matches exactly
     * one directory deep and misses `storefront/account/orders/*` - which is
     * how this guard first reported the cancel form missing.
     *
     * The admin views are excluded: they are Phase 4's, and their write
     * routes are not this suite's to vouch for.
     *
     * @return array<int, string>
     */
    private function storefrontViewFiles(): array
    {
        $files = [];

        foreach ([
            base_path('resources/views/storefront'),
            base_path('resources/views/components'),
        ] as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $walker = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($walker as $entry) {
                /** @var \SplFileInfo $entry */
                $path = str_replace('\\', '/', $entry->getPathname());

                if (! str_ends_with($path, '.blade.php') || str_contains($path, '/components/admin/')) {
                    continue;
                }

                $files[] = $path;
            }
        }

        return $files;
    }
}
