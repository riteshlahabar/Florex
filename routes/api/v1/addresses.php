<?php

declare(strict_types=1);

use Florex\Customers\Http\Controllers\Api\AddressController;
use Illuminate\Support\Facades\Route;

/*
| The address book. Authenticated throughout, and an IDOR surface: every
| endpoint resolves the address through a caller-scoped Action, which raises a
| not-found for somebody else's - so the answer is 404, never a 403 that would
| confirm the row exists.
*/

Route::middleware('auth:sanctum')->prefix('addresses')->name('api.v1.addresses.')->group(function (): void {
    Route::get('/', [AddressController::class, 'index'])->name('index');
    Route::post('/', [AddressController::class, 'store'])->name('store');

    Route::patch('{address}', [AddressController::class, 'update'])
        ->whereNumber('address')
        ->name('update');

    Route::delete('{address}', [AddressController::class, 'destroy'])
        ->whereNumber('address')
        ->name('destroy');

    Route::post('{address}/default', [AddressController::class, 'setDefault'])
        ->whereNumber('address')
        ->name('default');
});
