<?php

declare(strict_types=1);

namespace Florex\Admin\Http\Middleware;

use Closure;
use Florex\Admin\Enums\AdminAbility;
use Florex\Admin\Models\AdminUser;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Gates an admin route on one ability: `admin.can:orders.confirm`.
 *
 * Routes name what they need rather than who is allowed, so adding a role never
 * means editing a route file. Every admin route carries one of these - an
 * admin panel is exactly where missing endpoint authorization tends to be
 * forgotten, and it is on the security checklist in CLAUDE.md for that reason.
 *
 * An unknown ability string is a 403, never a pass. A typo in a route must fail
 * closed.
 */
class EnsureAdminCan
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        /** @var AdminUser|null $admin */
        $admin = $request->user('admin');

        if ($admin === null) {
            throw new AccessDeniedHttpException('Admin sign-in required.');
        }

        $required = AdminAbility::tryFrom($ability);

        if ($required === null || ! $admin->can($required)) {
            throw new AccessDeniedHttpException('Your role does not allow that.');
        }

        return $next($request);
    }
}
