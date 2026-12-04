<?php

declare(strict_types=1);

use Florex\Notifications\Http\Controllers\Api\NotificationController;
use Florex\Notifications\Http\Controllers\Api\NotificationPreferenceController;
use Illuminate\Support\Facades\Route;

/*
| The in-app notification centre and promotional opt-ins. Authenticated
| throughout, and `/notifications/{id}` is an IDOR surface: every endpoint
| resolves the row through a caller-scoped Action, which raises a not-found for
| somebody else's - so the answer is 404, never a 403 that would confirm the row
| exists.
|
| The two literal paths are declared BEFORE `{notification}` and the id pattern
| is constrained to a uuid, so `read-all` and `preferences` can never be read as
| a notification id.
|
| Device registration is not here: a device belongs to a customer, so it lives
| in the Customers module at routes/api/v1/devices.php.
*/

Route::middleware('auth:sanctum')
    ->prefix('notifications')
    ->name('api.v1.notifications.')
    ->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::get('unread-count', [NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('read-all', [NotificationController::class, 'readAll'])->name('read-all');

        Route::get('preferences', [NotificationPreferenceController::class, 'show'])->name('preferences.show');
        Route::patch('preferences', [NotificationPreferenceController::class, 'update'])->name('preferences.update');

        Route::post('{notification}/read', [NotificationController::class, 'read'])
            ->whereUuid('notification')
            ->name('read');

        Route::delete('{notification}', [NotificationController::class, 'destroy'])
            ->whereUuid('notification')
            ->name('destroy');
    });
