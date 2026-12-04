<?php

declare(strict_types=1);

use Florex\Customers\Http\Controllers\Api\DeviceController;
use Illuminate\Support\Facades\Route;

/*
| FCM device registration. Authenticated: a device belongs to a customer, and
| the Action scopes every write and delete to the caller.
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('devices', [DeviceController::class, 'store'])->name('api.v1.devices.store');

    // An FCM token is a long opaque string - the pattern admits the characters
    // Firebase actually uses and nothing that could change the route's shape.
    Route::delete('devices/{token}', [DeviceController::class, 'destroy'])
        ->where('token', '[A-Za-z0-9:_\-]+')
        ->name('api.v1.devices.destroy');
});
