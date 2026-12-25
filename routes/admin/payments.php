<?php

declare(strict_types=1);

use Florex\Payments\Http\Controllers\Admin\PaymentController;
use Illuminate\Support\Facades\Route;

/*
| Admin - payments and their refunds. Required inside the authenticated `admin.`
| group in routes/admin.php. Staff see every customer's payments, so the ability
| is the only gate. There is no import and no edit: a payment is only ever what
| Razorpay reported.
*/

Route::prefix('payments')->name('payments.')->middleware('admin.can:payments.view')->group(function (): void {
    Route::get('/', [PaymentController::class, 'index'])->name('index');
    Route::get('{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('show');
    Route::post('{payment}/refund', [PaymentController::class, 'refund'])
        ->middleware('admin.can:payments.refund')
        ->whereNumber('payment')->name('refund');
});
