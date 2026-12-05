<?php

declare(strict_types=1);

use Florex\Content\Http\Controllers\Admin\MediaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin - content
|--------------------------------------------------------------------------
|
| Required from routes/admin.php inside the authenticated `admin.` group, so
| every route here is already behind `auth:admin`; each still names its own
| ability. Split out to keep the main route file under the 300-line limit.
|
*/

Route::prefix('content')->name('content.')->middleware('admin.can:content.manage')->group(function (): void {
    Route::get('media', [MediaController::class, 'index'])->name('media.index');
    Route::post('media', [MediaController::class, 'store'])->name('media.store');
    Route::patch('media/{media}', [MediaController::class, 'update'])
        ->whereNumber('media')->name('media.update');
    Route::delete('media/{media}', [MediaController::class, 'destroy'])
        ->whereNumber('media')->name('media.destroy');
});
