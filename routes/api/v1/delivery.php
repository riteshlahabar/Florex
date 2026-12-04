<?php

declare(strict_types=1);

use Florex\Delivery\Http\Controllers\Api\DeliveryController;
use Illuminate\Support\Facades\Route;

/*
| Delivery - business rules 1, 2 and 4. All public: a customer checks whether
| FLOREX reaches them before being asked to sign in.
*/

Route::prefix('delivery')->name('api.v1.delivery.')->group(function (): void {
    // Throttled: a loop over every Indian PIN would map the delivery footprint.
    Route::get('check/{pincode}', [DeliveryController::class, 'check'])
        ->middleware('throttle:pincode')
        ->name('check');

    Route::get('dates', [DeliveryController::class, 'dates'])->name('dates');
    Route::get('slots', [DeliveryController::class, 'slots'])->name('slots');
});
