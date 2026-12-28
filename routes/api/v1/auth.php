<?php

declare(strict_types=1);

use Florex\Customers\Http\Controllers\Api\AccountDeletionController;
use Florex\Customers\Http\Controllers\Api\AuthController;
use Florex\Customers\Http\Controllers\Api\AvatarController;
use Florex\Customers\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;

/*
| Auth and profile. FLOREX emails a one-time code and exchanges a verified one
| for a Sanctum token - see docs/03-api/authentication.md.
*/

/*
 | Public: the code is the authorization. Throttled hard on both steps - send
 | is a button that makes FLOREX's mail server deliver somewhere, and verify is
 | where a six-digit code would be guessed at.
 |
 | The throttle is per IP and is the outer guard; the per-address cooldown and
 | the per-code attempt cap live in the Actions, because an attacker with many
 | addresses or many IPs has to meet all three.
 */
Route::post('auth/otp/send', [AuthController::class, 'sendOtp'])
    ->middleware('throttle:auth')
    ->name('api.v1.auth.otp.send');

Route::post('auth/otp/verify', [AuthController::class, 'verifyOtp'])
    ->middleware('throttle:auth')
    ->name('api.v1.auth.otp.verify');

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

    // Two steps, like sign-in and throttled with it: a code, then the code back.
    Route::controller(AccountDeletionController::class)->middleware('throttle:auth')->prefix('me/deletion')->group(function (): void {
        Route::post('code', 'sendCode')->name('api.v1.me.deletion.code');
        Route::post('/', 'store')->name('api.v1.me.deletion.store');
    });

    // Each call writes or deletes a file, so both are throttled per customer.
    Route::middleware('throttle:avatar')->group(function (): void {
        Route::post('me/avatar', [AvatarController::class, 'store'])->name('api.v1.me.avatar.store');
        Route::delete('me/avatar', [AvatarController::class, 'destroy'])->name('api.v1.me.avatar.destroy');
    });
});
