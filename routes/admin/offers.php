<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\ImportController;
use Florex\Offers\Http\Controllers\Admin\CouponController;
use Florex\Offers\Http\Controllers\Admin\OfferController;
use Florex\Offers\Imports\CouponImporter;
use Florex\Offers\Imports\OfferImporter;
use Illuminate\Support\Facades\Route;

/*
| Admin - coupons and offer collections. Required inside the authenticated
| `admin.` group in routes/admin.php.
*/

Route::prefix('offers')->name('offers.')->middleware('admin.can:offers.manage')->group(function (): void {
    Route::get('coupons', [CouponController::class, 'index'])->name('coupons.index');
    Route::get('coupons/create', [CouponController::class, 'create'])->name('coupons.create');
    Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
    Route::post('coupons/import', ImportController::class)
        ->defaults('importer', CouponImporter::class)->name('coupons.import');
    Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])->whereNumber('coupon')->name('coupons.edit');
    Route::patch('coupons/{coupon}', [CouponController::class, 'update'])->whereNumber('coupon')->name('coupons.update');
    Route::post('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->whereNumber('coupon')->name('coupons.toggle');
    Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->whereNumber('coupon')->name('coupons.destroy');

    Route::get('collections', [OfferController::class, 'index'])->name('collections.index');
    Route::get('collections/create', [OfferController::class, 'create'])->name('collections.create');
    Route::post('collections', [OfferController::class, 'store'])->name('collections.store');
    Route::post('collections/import', ImportController::class)
        ->defaults('importer', OfferImporter::class)->name('collections.import');
    Route::get('collections/{offer}/edit', [OfferController::class, 'edit'])->whereNumber('offer')->name('collections.edit');
    Route::patch('collections/{offer}', [OfferController::class, 'update'])->whereNumber('offer')->name('collections.update');
    Route::post('collections/{offer}/toggle', [OfferController::class, 'toggle'])->whereNumber('offer')->name('collections.toggle');
    Route::delete('collections/{offer}', [OfferController::class, 'destroy'])->whereNumber('offer')->name('collections.destroy');
});
