<?php

declare(strict_types=1);

namespace Florex\Admin\Support;

use Florex\Admin\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Where a signed-in admin starts: the first sidebar page their role may open.
 * Not every role may open the dashboard, so nothing should assume it.
 */
class AdminHome
{
    private const string GATE = 'admin.can:';

    public function __construct(private readonly AdminNavigation $navigation) {}

    public function url(AdminUser $admin): string
    {
        return $this->navigation->firstUrl($admin) ?? route('admin.dashboard');
    }

    /**
     * The page asked for before signing in, when it is a panel page this admin
     * may open; otherwise their home.
     */
    public function afterLogin(AdminUser $admin, ?string $intended): string
    {
        return $intended !== null && $this->mayOpen($admin, $intended) ? $intended : $this->url($admin);
    }

    /**
     * Asks the route's own `admin.can:` gates, so this cannot disagree with
     * what the page itself will answer.
     */
    private function mayOpen(AdminUser $admin, string $url): bool
    {
        try {
            $route = Route::getRoutes()->match(Request::create($url));
        } catch (HttpException) {
            return false;
        }

        if (! $route->named('admin.*')) {
            return false;
        }

        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, self::GATE)
                && ! $admin->can(Str::after($middleware, self::GATE))) {
                return false;
            }
        }

        return true;
    }
}
