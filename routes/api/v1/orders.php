<?php

declare(strict_types=1);

use Florex\Orders\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

/*
| Orders. Authenticated throughout - a guest builds a cart but signs in to buy.
|
| Order numbers are sequential (FX10248), which is exactly why a lookup must be
| caller-scoped and answer 404 rather than 403: a 403 would confirm which
| numbers exist and let someone walk the sequence.
*/

Route::middleware('auth:sanctum')->prefix('orders')->name('api.v1.orders.')->group(function (): void {
    // Writes nothing. Checkout calls it on every change.
    Route::post('quote', [OrderController::class, 'quote'])->middleware('customer.approved')->name('quote');

    // Placement holds stock and a slot place: throttled per customer.
    Route::post('/', [OrderController::class, 'store'])->middleware(['customer.approved', 'throttle:checkout'])->name('store');
    Route::get('/', [OrderController::class, 'index'])->name('index');

    Route::get('{orderNumber}', [OrderController::class, 'show'])
        ->where('orderNumber', 'FX[0-9]+')
        ->name('show');

    Route::get('{orderNumber}/tracking', [OrderController::class, 'tracking'])
        ->where('orderNumber', 'FX[0-9]+')
        ->name('tracking');

    Route::post('{orderNumber}/pay', [OrderController::class, 'pay'])
        ->middleware(['customer.approved', 'throttle:payment'])
        ->where('orderNumber', 'FX[0-9]+')
        ->name('pay');

    Route::post('{orderNumber}/cancel', [OrderController::class, 'cancel'])
        ->where('orderNumber', 'FX[0-9]+')
        ->name('cancel');
});
