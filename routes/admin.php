<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\AuthController;
use Florex\Admin\Http\Controllers\DashboardController;
use Florex\Orders\Http\Controllers\Admin\ConfirmationQueueController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
|
| Separate guard (`admin`), separate table (`admin_users`). Customers are
| phone-keyed with no password at all (D4), so staff cannot share that table.
|
| EVERY authenticated route carries an `admin.can:` ability. An admin panel is
| exactly where missing endpoint authorization gets forgotten, and it is on the
| security checklist in CLAUDE.md for that reason. Routes name the ability they
| need, never the role - see Florex\Admin\Enums\AdminAbility.
|
*/

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        // Throttled: this is the only password in FLOREX.
        Route::post('login', [AuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.attempt');
    });

    Route::middleware('auth:admin')->group(function (): void {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        /*
         * At `/admin/dashboard`, not `/admin`.
         *
         * The storefront ends with a one-segment CMS catch-all
         * (`routes/web.php`: `/{slug}` where slug is `[a-z0-9-]+`), which is
         * registered before this file and so swallows a bare `/admin` and
         * answers 404 - "no such page". The redirect below is registered for
         * when the storefront excludes reserved prefixes from that pattern;
         * until then it is unreachable, which is why the dashboard does not
         * depend on it.
         */
        Route::get('dashboard', DashboardController::class)
            ->middleware('admin.can:orders.view')
            ->name('dashboard');

        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');

        /*
         * Business rule 5. These customers have already paid and are waiting,
         * so this queue is the panel's whole reason to exist.
         */
        Route::prefix('orders')->name('orders.')->group(function (): void {
            Route::get('confirmation-queue', [ConfirmationQueueController::class, 'index'])
                ->middleware('admin.can:orders.view')
                ->name('queue');

            Route::post('{order}/confirm', [ConfirmationQueueController::class, 'confirm'])
                ->middleware('admin.can:orders.confirm')
                ->whereNumber('order')
                ->name('confirm');

            Route::post('{order}/reject', [ConfirmationQueueController::class, 'reject'])
                ->middleware('admin.can:orders.confirm')
                ->whereNumber('order')
                ->name('reject');
        });
    });
});
