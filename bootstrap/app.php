<?php

use App\Http\Middleware\SecurityHeaders;
use App\Support\Api\ApiExceptionRenderer;
use App\Support\Exceptions\DomainRuleException;
use Florex\Admin\Http\Middleware\EnsureAdminCan;
use Florex\Customers\Http\Middleware\EnsureCustomerApproved;
use Florex\Customers\Http\Middleware\LogOutDisabledCustomer;
use Florex\Notifications\Actions\ReportUnexpectedErrorAction;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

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
            ValidatePostSize::class,
        ]);

        /*
         * The form-size check runs inside the web group, not globally: PHP has
         * already thrown an oversized form away, and only a request with a
         * session can be sent back with a message (see withExceptions below).
         * It goes before the CSRF check, which would otherwise answer 419 - the
         * token was thrown away with the rest of the form.
         */
        $middleware->remove(ValidatePostSize::class);
        $middleware->insertAfterInGroup('web', ShareErrorsFromSession::class, ValidatePostSize::class);

        // A customer disabled by staff is signed out of the website at their
        // next request, whatever session or remember cookie they still hold.
        $middleware->web(append: [LogOutDisabledCustomer::class]);

        // Admin routes gate on an ability, never on a role - see
        // Florex\Admin\Enums\AdminAbility and routes/admin.php.
        $middleware->alias([
            'admin.can' => EnsureAdminCan::class,
            // After `auth`: prices, cart and checkout are for approved customers.
            'customer.approved' => EnsureCustomerApproved::class,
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
        // Staff hear of an error nobody expected. The log is still written.
        $exceptions->report(function (Throwable $e): void {
            rescue(fn () => app(ReportUnexpectedErrorAction::class)->handle($e), report: false);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every API failure leaves as the documented error envelope with a
        // stable code - see App\Support\Api\ApiExceptionRenderer.
        $exceptions->render(new ApiExceptionRenderer);

        // A form over PHP's post_max_size. Nothing of it reached Laravel, so
        // there is no old input to put back - say so rather than show a 413.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            return back(fallback: $request->is('admin*') ? route('admin.home') : '/')
                ->withErrors(['upload' => 'Nothing was saved: the photos were too large to send together. Please choose smaller photos, or save with one photo and add the others after.']);
        });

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
            $fallback = $request->is('admin*') ? route('admin.home') : '/';

            return back(fallback: $fallback)
                ->withInput()
                ->withErrors([$e->field() ?? 'rule' => $e->getMessage()]);
        });
    })->create();
