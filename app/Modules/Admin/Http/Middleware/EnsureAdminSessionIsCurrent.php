<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Middleware;

use Closure;
use Florex\Admin\Models\AdminUser;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends an admin's open sign-in at their next request once they are switched off
 * or their password is changed. Runs after `auth:admin` on every panel route and
 * on Livewire updates.
 *
 * A changed role needs nothing here: EnsureAdminCan reads it from the database
 * on every request.
 *
 * Only the admin guard is signed out. The session is shared with the storefront,
 * so a customer in the same browser stays signed in - which is why this is not
 * Laravel's own AuthenticateSession.
 */
final class EnsureAdminSessionIsCurrent
{
    /** Written by the session guard itself at sign-in. */
    private const string PASSWORD_HASH = 'password_hash_admin';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('admin');
        $admin = $guard->user();

        if (! $admin instanceof AdminUser) {
            return $next($request);
        }

        $hash = $guard->hashPasswordForCookie($admin->getAuthPassword());

        // Missing after a "remember me" sign-in, whose cookie the guard has
        // already checked against the password.
        if (! session()->has(self::PASSWORD_HASH)) {
            session()->put(self::PASSWORD_HASH, $hash);
        }

        if ($admin->is_active && hash_equals($hash, (string) session(self::PASSWORD_HASH))) {
            return $next($request);
        }

        $guard->logoutCurrentDevice();
        session()->forget(self::PASSWORD_HASH);
        session()->migrate(true);
        session()->regenerateToken();

        throw new AuthenticationException('Please sign in again.', ['admin'], route('admin.login'));
    }
}
