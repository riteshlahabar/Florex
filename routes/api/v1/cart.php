<?php

declare(strict_types=1);

use Florex\Cart\Http\Controllers\Api\CartController;
use Florex\Cart\Http\Controllers\Api\CartCouponController;
use Florex\Cart\Http\Controllers\Api\WishlistController;
use Illuminate\Support\Facades\Route;

/*
| Cart and wishlist.
|
| The cart works signed in OR as a guest: an authenticated caller's cart is
| found by user id, a guest's by the `X-Cart-Token` header, which the API issues
| on the first cart call. The wishlist is authenticated only - it is a list a
| customer returns to, so it needs an account to return to.
*/

Route::prefix('cart')->name('api.v1.cart.')->group(function (): void {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');

    Route::post('items', [CartController::class, 'store'])->name('items.store');

    // Item ids are numeric and scoped to the resolved cart inside the Action,
    // so another cart's line is a not-found rather than someone else's flowers.
    Route::patch('items/{item}', [CartController::class, 'update'])
        ->whereNumber('item')
        ->name('items.update');

    Route::delete('items/{item}', [CartController::class, 'destroy'])
        ->whereNumber('item')
        ->name('items.destroy');

    // Throttled: an unlimited coupon field is a way to enumerate live codes.
    Route::post('coupon', [CartCouponController::class, 'store'])
        ->middleware('throttle:coupon')
        ->name('coupon.store');

    Route::delete('coupon', [CartCouponController::class, 'destroy'])->name('coupon.destroy');

    // Called straight after sign-in, so it needs the new token.
    Route::post('merge', [CartController::class, 'merge'])
        ->middleware('auth:sanctum')
        ->name('merge');
});

Route::middleware('auth:sanctum')->prefix('wishlist')->name('api.v1.wishlist.')->group(function (): void {
    Route::get('/', [WishlistController::class, 'index'])->name('index');
    Route::post('/', [WishlistController::class, 'store'])->name('store');

    Route::delete('{productId}', [WishlistController::class, 'destroy'])
        ->whereNumber('productId')
        ->name('destroy');
});
