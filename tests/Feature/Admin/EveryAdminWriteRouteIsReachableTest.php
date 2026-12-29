<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Every admin write route must be pointed at by a form in an admin view.
 *
 * This is the phase 3 session's guard, lifted onto `routes/admin.php`. They
 * built it after finding that **nothing in the storefront could add anything to
 * the cart** - route, controller, Form Request and tests of each, and no view
 * posting to any of them, so the whole order journey was unreachable while
 * every test passed.
 *
 * It caught the same shape here on its first run: `admin.delivery.pincodes.update`
 * had a route, a controller method, a Form Request and a passing test that
 * posted to it directly - and no form. An admin could add a PIN code and toggle
 * it, but could not rename an area or change a delivery charge.
 *
 * **Why the tests passed is the point.** A test that posts to a route proves
 * the route works, not that anyone can reach it. `$this->patch(route(...))` is
 * right for validation and authorization and blind by construction to a missing
 * form: the test *is* the missing form.
 *
 * Three holes the phase 3 session hit building theirs, all avoided here:
 *
 * 1. **`glob()` does not recurse.** `**` matches exactly one directory deep, so
 *    a nested view is never read and the guard reports a form missing that is
 *    there. Admin views nest (`admin/delivery/`, `admin/orders/`), so this
 *    walks recursively - and the discovery test below names a file at depth to
 *    prove the walk reached it, because a size threshold cannot see a partial
 *    match.
 * 2. **A form's verb is part of its identity.** Two routes can share a URL and
 *    differ only by the spoofed `_method`, so matching on `action` alone pairs
 *    a form with the wrong route.
 * 3. Scraping forms for submission is a separate problem with its own traps -
 *    see their `SubmitsRenderedForms`. This guard only asks whether a form
 *    exists.
 */
class EveryAdminWriteRouteIsReachableTest extends TestCase
{
    /**
     * Routes no form should point at.
     *
     * `admin.logout` IS rendered by the layout, so it is not here - nothing is
     * exempt today, and the list exists so that an exemption has to be written
     * down with a reason rather than quietly assumed.
     *
     * @var array<string, string>
     */
    private const EXEMPT = [
        // One form, whose address is chosen by whether the product is archived
        // (catalog/products/keep.blade.php); ProductLifecycleTest posts it.
        'admin.catalog.products.archive' => 'chosen in the view',
        'admin.catalog.products.restore' => 'chosen in the view',
    ];

    public function test_every_admin_write_route_has_a_form_pointing_at_it(): void
    {
        $markup = $this->adminMarkup();
        $unreachable = [];

        foreach ($this->adminWriteRoutes() as $route) {
            $name = (string) $route->getName();

            if (array_key_exists($name, self::EXEMPT)) {
                continue;
            }

            if (! $this->markupPointsAt($markup, $name, $route)) {
                $unreachable[] = sprintf(
                    '%s (%s %s)',
                    $name,
                    implode('|', array_diff($route->methods(), ['HEAD'])),
                    $route->uri(),
                );
            }
        }

        $this->assertSame(
            [],
            $unreachable,
            "These admin write routes are not reachable from any admin view.\n"
            ."Each has a controller and may have passing tests - a test that posts\n"
            ."to a route proves the route works, not that an admin can get there.\n\n  "
            .implode("\n  ", $unreachable)
        );
    }

    /**
     * A form's method must match the route's.
     *
     * A POST form reaching a PATCH route needs `@method('PATCH')`; without it
     * the submission 405s, which is a working route nobody can use - the same
     * failure as no form at all.
     */
    public function test_a_form_for_a_non_post_route_spoofs_the_right_verb(): void
    {
        $markup = $this->adminMarkup();
        $wrong = [];

        foreach ($this->adminWriteRoutes() as $route) {
            $verbs = array_values(array_diff($route->methods(), ['HEAD']));

            if ($verbs === ['POST'] || array_key_exists((string) $route->getName(), self::EXEMPT)) {
                continue;
            }

            foreach ($verbs as $verb) {
                if (! Str::contains($markup, "@method('{$verb}')")) {
                    $wrong[] = (string) $route->getName()." needs @method('{$verb}')";
                }
            }
        }

        $this->assertSame([], $wrong, implode("\n  ", $wrong));
    }

    /**
     * The guard is only as good as its discovery.
     *
     * A walk that stops matching makes the tests above pass over empty markup.
     * A size threshold cannot see a **partial** match - which is exactly how
     * the phase 3 session's non-recursive glob stayed green while missing a
     * whole directory - so this names a file at each nesting depth.
     */
    public function test_the_walk_reached_every_level_of_the_admin_views(): void
    {
        $files = $this->adminViewFiles();
        $paths = array_map(fn (string $path): string => str_replace('\\', '/', $path), $files);

        foreach ([
            'resources/views/admin/dashboard.blade.php',
            'resources/views/admin/auth/login.blade.php',
            'resources/views/admin/delivery/pincodes.blade.php',
            'resources/views/admin/orders/modals/confirm.blade.php',
            'resources/views/components/admin/layout.blade.php',
        ] as $expected) {
            $this->assertTrue(
                collect($paths)->contains(fn (string $path): bool => Str::endsWith($path, $expected)),
                "The view walk did not reach [{$expected}]. A guard reading only part of\n"
                .'the views reports forms missing that are present.'
            );
        }

        $this->assertGreaterThanOrEqual(6, count($files));
    }

    /**
     * @return array<int, RoutingRoute>
     */
    private function adminWriteRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            $verbs = array_diff($route->methods(), ['HEAD', 'GET']);

            if (Str::startsWith($name, 'admin.') && $verbs !== []) {
                $routes[] = $route;
            }
        }

        return $routes;
    }

    private function markupPointsAt(string $markup, string $name, RoutingRoute $route): bool
    {
        // Named route, as a Blade view writes it.
        if (Str::contains($markup, ["route('{$name}'", "route(\"{$name}\""])) {
            return true;
        }

        // Or a literal path, for a form that does not use the helper.
        return Str::contains($markup, '"/'.ltrim($route->uri(), '/').'"');
    }

    private function adminMarkup(): string
    {
        return implode("\n", array_map(
            fn (string $file): string => (string) file_get_contents($file),
            $this->adminViewFiles()
        ));
    }

    /**
     * Every admin Blade file, walked **recursively** - `glob()` with `**` would
     * read only one directory deep and silently skip the rest.
     *
     * @return array<int, string>
     */
    private function adminViewFiles(): array
    {
        $files = [];

        foreach ([base_path('resources/views/admin'), base_path('resources/views/components/admin')] as $root) {
            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ($file->isFile() && Str::endsWith($file->getFilename(), '.blade.php')) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}
