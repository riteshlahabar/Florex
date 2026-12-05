<?php

use App\Http\Middleware\SecurityHeaders;
use App\Support\Api\ApiExceptionRenderer;
use App\Support\Exceptions\DomainRuleException;
use Florex\Admin\Http\Middleware\EnsureAdminCan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        // The Flutter app ships to stores and old builds keep calling the
        // contract they were compiled against, so the version is in the prefix
        // and routes/api.php declares paths without it.
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // The admin panel is a second web surface on its own guard, so it
            // gets its own route file rather than a prefix buried inside
            // routes/web.php. It needs the `web` middleware group for the
            // session its guard authenticates against.
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The API is stateless: callers authenticate with a Sanctum bearer
        // token, never a session cookie. The Blade storefront exchanges the
        // same Firebase token for its own session on the web side.
        $middleware->append(SecurityHeaders::class);

        $middleware->api(prepend: [
            ThrottleRequests::class.':api',
        ]);

        // Admin routes gate on an ability, never on a role - see
        // Florex\Admin\Enums\AdminAbility and routes/admin.php.
        $middleware->alias([
            'admin.can' => EnsureAdminCan::class,
        ]);

        /*
         * An unauthenticated admin belongs at the admin sign-in screen, not
         * the customer one.
         *
         * The storefront branch must stay `route('login')` - Laravel's own
         * default. Sending a guest to `/` instead throws away the intended URL
         * that `redirect()->guest()` has just stashed, so the customer lands on
         * the homepage with no sign-in form and no explanation.
         */
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin*')
            ? route('admin.login')
            : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every API failure leaves as the documented error envelope with a
        // stable code - see App\Support\Api\ApiExceptionRenderer.
        $exceptions->render(new ApiExceptionRenderer);

        /*
         * The same refused business rule, for a Blade request.
         *
         * Without this, a rule the domain enforces reaches staff as a 500 -
         * two admins clicking Confirm on the same order would show the second
         * one a crash page instead of "that order has already been confirmed".
         * The API renderer above returns null for non-JSON requests, so this
         * picks them up and shows the message where a form error would go.
         */
        $exceptions->render(function (DomainRuleException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            // The fallback matters: `back()` defaults to `/` when there is no
            // referer, which would bounce a member of staff out of the panel
            // and onto the customer storefront, carrying an error message they
            // would then see on a shop page.
            $fallback = $request->is('admin*') ? route('admin.dashboard') : '/';

            return back(fallback: $fallback)
                ->withInput()
                ->withErrors([$e->field() ?? 'rule' => $e->getMessage()]);
        });
    })->create();
