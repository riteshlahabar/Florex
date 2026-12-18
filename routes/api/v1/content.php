<?php

declare(strict_types=1);

use Florex\Content\Http\Controllers\Api\AppVersionController;
use Florex\Content\Http\Controllers\Api\ContactController;
use Florex\Content\Http\Controllers\Api\ContentController;
use Florex\Content\Http\Controllers\Api\HomeController;
use Illuminate\Support\Facades\Route;

/*
| Admin-editable content. All public - the app draws its chrome and home screen
| before a customer signs in.
|
| Nothing here is hardcoded on either client: every string, link, banner and
| menu item is a row an admin edits.
*/

Route::prefix('content')->name('api.v1.content.')->group(function (): void {
    // One round trip for a cold start: settings, header menu, categories, version gate.
    Route::get('bootstrap', [ContentController::class, 'bootstrap'])->name('bootstrap');

    Route::get('home', HomeController::class)->name('home');
    Route::get('settings', [ContentController::class, 'settings'])->name('settings');
    Route::get('faqs', [ContentController::class, 'faqs'])->name('faqs');

    Route::get('menus/{location}', [ContentController::class, 'menu'])
        ->where('location', '[a-z_]+')
        ->name('menus.show');

    Route::get('pages/{slug}', [ContentController::class, 'page'])
        ->where('slug', '[a-z0-9-]+')
        ->name('pages.show');
});

// Writes a row an admin has to read, so it is throttled hardest of all:
// 3 per 10 minutes per IP.
Route::post('content/contact', ContactController::class)
    ->middleware('throttle:contact')
    ->name('api.v1.content.contact');

/*
| The version gate. Public, and deliberately dependency-free: it has to answer
| even when the client is too old to call anything else.
*/
Route::get('app/version', AppVersionController::class)->name('api.v1.app.version');
