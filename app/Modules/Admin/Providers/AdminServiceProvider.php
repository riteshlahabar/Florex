<?php

declare(strict_types=1);

namespace Florex\Admin\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Admin\Console\CheckBackupCommand;
use Florex\Admin\Console\CreateAdminUserCommand;
use Florex\Admin\Console\RunBackupCommand;
use Florex\Admin\Http\Livewire\Admin\AdminUsersTable;
use Florex\Admin\Http\Livewire\Admin\AuditLogTable;
use Florex\Admin\Http\Middleware\EnsureAdminCan;
use Florex\Admin\Http\Middleware\EnsureAdminSessionIsCurrent;
use Florex\Admin\Models\AdminUser;
use Florex\Admin\Support\AdminNavigation;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

/**
 * The admin panel's own module: admin accounts, their roles, and the panel
 * chrome.
 *
 * It is a module rather than a slice of Customers because an admin is not a
 * customer - customers are phone-keyed and have no password at all (D4), while
 * an admin signs in with an email and a password. Sharing the `users` table
 * would mean reopening the password column that decision deliberately closed.
 *
 * The per-feature admin screens do NOT live here. An order screen belongs to
 * Orders, a product screen to Catalog - see docs/05-admin/screens.md, which
 * maps every screen to its module. This module owns only what is admin and
 * nothing else.
 */
class AdminServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Admin';

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([CreateAdminUserCommand::class, RunBackupCommand::class, CheckBackupCommand::class]);
        }

        $this->registerSchedule();

        /*
         * Livewire updates (sort, search, page, export) arrive at /livewire/update,
         * not at the admin route. Persistent middleware re-runs the original
         * route's `admin.can:` check on every update, so an admin who loses the
         * ability (or is disabled) cannot keep driving a table they once opened.
         */
        Livewire::addPersistentMiddleware([EnsureAdminSessionIsCurrent::class, EnsureAdminCan::class]);

        Livewire::component('admin.system.admin-users-table', AdminUsersTable::class);
        Livewire::component('admin.system.audit-log-table', AuditLogTable::class);

        /*
         * The sidebar renders on every admin screen, so it cannot be a
         * controller's job to pass it: every controller would have to remember,
         * and the one that forgot would render a panel with no navigation. A
         * composer on the layout means the chrome supplies its own.
         *
         * `sections()` is called on render, not here - the signed-in admin
         * decides what is in it, and the badge counts must not be queried for
         * a request that never shows the sidebar (the sign-in screen).
         */
        View::composer('components.admin.layout', function ($view): void {
            $admin = auth('admin')->user();

            $view->with('navSections', app(AdminNavigation::class)->sections(
                $admin instanceof AdminUser ? $admin : null
            ));
        });
    }

    private function registerSchedule(): void
    {
        if (! config('backup.scheduled')) {
            return;
        }

        // The lock outlives a killed run by three hours, not by a day, so the
        // next night always gets its backup.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(RunBackupCommand::class)
                ->dailyAt((string) config('backup.daily_at'))
                ->withoutOverlapping(180);
        });
    }
}
