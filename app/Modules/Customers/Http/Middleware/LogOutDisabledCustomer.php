<?php

declare(strict_types=1);

namespace Florex\Customers\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a disabled customer out of the website at their next request.
 *
 * Disabling deletes the customer's session rows and rotates their remember
 * token (SetCustomerActiveAction), but a session held in a driver this app
 * cannot enumerate - or a request already in flight - would otherwise carry
 * on. This closes that gap for every web request.
 *
 * Only the customer guard is signed out and the session id regenerated. The
 * session is not invalidated: staff signed in to the admin panel in the same
 * browser share it. On an admin page the request carries on; on the
 * storefront the customer is sent to the sign-in page with the reason.
 */
final class LogOutDisabledCustomer
{
    public const MESSAGE = 'Your FLOREX account has been disabled. Please contact FLOREX for help.';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');
        $user = $guard->user();

        // Strictly false: the column defaults to true, and an in-memory model
        // that never loaded it (null) is not a disabled account.
        if ($user === null || $user->getAttribute('is_active') !== false) {
            return $next($request);
        }

        $guard->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        return redirect()->route('login')->with('status', self::MESSAGE);
    }
}
