<?php

declare(strict_types=1);

use Florex\Content\Http\Controllers\Admin\ContactSubmissionController;
use Florex\Customers\Http\Controllers\Admin\CustomerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin - customers and their messages
|--------------------------------------------------------------------------
|
| Required from routes/admin.php inside the authenticated `admin.` group.
| Reading needs customers.view; approving or disabling an account needs
| customers.manage, and moving a message along needs enquiries.manage.
|
*/

Route::prefix('customers')->name('customers.')->group(function (): void {
    Route::middleware('admin.can:customers.view')->group(function (): void {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('show');

        Route::get('messages', [ContactSubmissionController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [ContactSubmissionController::class, 'show'])
            ->whereNumber('message')->name('messages.show');
    });

    Route::middleware('admin.can:customers.manage')->group(function (): void {
        Route::post('{customer}/approval', [CustomerController::class, 'approval'])->whereNumber('customer')->name('approval');
        Route::post('{customer}/toggle', [CustomerController::class, 'toggle'])->whereNumber('customer')->name('toggle');
    });

    Route::patch('messages/{message}', [ContactSubmissionController::class, 'update'])
        ->middleware('admin.can:enquiries.manage')
        ->whereNumber('message')->name('messages.update');
});
