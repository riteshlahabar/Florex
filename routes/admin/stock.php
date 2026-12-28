<?php

declare(strict_types=1);

use Florex\Catalog\Http\Controllers\Admin\StockController;
use Illuminate\Support\Facades\Route;

/*
| Admin - stock and its history. Required inside the authenticated `admin.`
| group in routes/admin.php. Apart from the rest of the catalogue, because
| Operations count stock but do not edit products.
*/

Route::prefix('catalog/stock')->name('catalog.stock.')->middleware('admin.can:stock.manage')->group(function (): void {
    Route::get('/', [StockController::class, 'index'])->name('index');
    Route::get('{variant}', [StockController::class, 'show'])->whereNumber('variant')->name('show');
    Route::post('{variant}', [StockController::class, 'adjust'])->whereNumber('variant')->name('adjust');
});
