<?php

declare(strict_types=1);

use Florex\Notifications\Http\Controllers\Admin\CampaignController;
use Illuminate\Support\Facades\Route;

/*
| Admin - campaigns: messages to customers who asked for offers. Required inside
| the authenticated `admin.` group in routes/admin.php.
*/

Route::prefix('campaigns')->name('campaigns.')->middleware('admin.can:offers.manage')->group(function (): void {
    Route::get('/', [CampaignController::class, 'index'])->name('index');
    Route::get('create', [CampaignController::class, 'create'])->name('create');
    Route::post('/', [CampaignController::class, 'store'])->name('store');
    Route::get('{campaign}', [CampaignController::class, 'show'])->whereNumber('campaign')->name('show');
    Route::get('{campaign}/edit', [CampaignController::class, 'edit'])->whereNumber('campaign')->name('edit');
    Route::patch('{campaign}', [CampaignController::class, 'update'])->whereNumber('campaign')->name('update');
    Route::post('{campaign}/send', [CampaignController::class, 'send'])->whereNumber('campaign')->name('send');
    Route::delete('{campaign}', [CampaignController::class, 'destroy'])->whereNumber('campaign')->name('destroy');
});
