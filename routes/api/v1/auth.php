<?php

declare(strict_types=1);

use Florex\Customers\Http\Controllers\Api\AuthController;
use Florex\Customers\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
| Auth and profile. Firebase sends the OTP; these endpoints only verify the
| resulting ID token and exchange it for a Sanctum token.
*/

// Public: the token itself is the authorization. Throttled hard, because this
// is where a stolen Firebase ID token would be tried.
Route::post('auth/firebase', [AuthController::class, 'firebase'])
    ->middleware('throttle:auth')
    ->name('api.v1.auth.firebase');

Route::middleware('auth:sanctum')->group(function (): void {
    // Rotation is throttled with sign-in: a leaked token must not be
    // refreshable in a loop to keep itself alive indefinitely.
    Route::post('auth/refresh', [AuthController::class, 'refresh'])
        ->middleware('throttle:auth')
        ->name('api.v1.auth.refresh');

    Route::post('auth/logout', [AuthController::class, 'logout'])
        ->name('api.v1.auth.logout');

    Route::get('me', [ProfileController::class, 'show'])->name('api.v1.me.show');
    Route::patch('me', [ProfileController::class, 'update'])->name('api.v1.me.update');
});
