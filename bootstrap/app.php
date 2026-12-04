<?php

use App\Support\Api\ApiExceptionRenderer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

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
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The API is stateless: callers authenticate with a Sanctum bearer
        // token, never a session cookie. The Blade storefront exchanges the
        // same Firebase token for its own session on the web side.
        $middleware->api(prepend: [
            ThrottleRequests::class.':api',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every API failure leaves as the documented error envelope with a
        // stable code - see App\Support\Api\ApiExceptionRenderer.
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
