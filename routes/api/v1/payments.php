<?php

declare(strict_types=1);

use Florex\Payments\Http\Controllers\Api\PaymentController;
use Florex\Payments\Http\Controllers\Api\RazorpayWebhookController;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

/*
| Payments. The Razorpay order is opened by POST /orders and
| POST /orders/{orderNumber}/pay; here it is only verified and read.
*/

Route::middleware(['auth:sanctum', 'customer.approved'])->prefix('payments')->name('api.v1.payments.')->group(function (): void {
    Route::post('verify', [PaymentController::class, 'verify'])->middleware('throttle:payment')->name('verify');

    Route::get('{orderNumber}', [PaymentController::class, 'show'])
        ->where('orderNumber', 'FX[0-9]+')
        ->name('show');
});

// Public: the signature over the raw body is the authentication. Its own, wider
// limiter replaces the blanket one, which a busy evening's events could reach.
Route::post('webhooks/razorpay', RazorpayWebhookController::class)
    ->withoutMiddleware(ThrottleRequests::class.':api')
    ->middleware('throttle:webhook')
    ->name('api.v1.webhooks.razorpay');
