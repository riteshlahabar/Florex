<?php

declare(strict_types=1);

use Florex\Catalog\Http\Controllers\Admin\ContentReportController;
use Florex\Catalog\Http\Controllers\Admin\ProductQuestionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin - product questions and reported content
|--------------------------------------------------------------------------
|
| Required from routes/admin.php inside the authenticated `admin.` group.
|
*/

Route::prefix('questions')->name('questions.')->middleware('admin.can:catalog.questions')->group(function (): void {
    Route::get('/', [ProductQuestionController::class, 'index'])->name('index');
    Route::get('{question}', [ProductQuestionController::class, 'show'])->whereNumber('question')->name('show');
    Route::patch('{question}', [ProductQuestionController::class, 'answer'])->whereNumber('question')->name('answer');
    Route::post('{question}/publish', [ProductQuestionController::class, 'publish'])->whereNumber('question')->name('publish');
    Route::post('{question}/reject', [ProductQuestionController::class, 'reject'])->whereNumber('question')->name('reject');
});

Route::prefix('reported')->name('reported.')->middleware('admin.can:catalog.reviews')->group(function (): void {
    Route::get('/', [ContentReportController::class, 'index'])->name('index');
    Route::post('{report}/keep', [ContentReportController::class, 'keep'])->whereNumber('report')->name('keep');
    Route::post('{report}/remove', [ContentReportController::class, 'remove'])->whereNumber('report')->name('remove');
});
