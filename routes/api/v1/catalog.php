<?php

declare(strict_types=1);

use Florex\Catalog\Http\Controllers\Api\CategoryController;
use Florex\Catalog\Http\Controllers\Api\ColourController;
use Florex\Catalog\Http\Controllers\Api\ProductController;
use Florex\Catalog\Http\Controllers\Api\ReviewController;
use Florex\Catalog\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;

/*
| Catalogue. All public - browsing, filtering and reading reviews happen before
| a customer ever signs in. Submitting a review is the one authenticated action
| here and arrives with the Review endpoints.
|
| Slugs are constrained, so a product path cannot match an arbitrary string and
| end up as a repository lookup for something that is not a slug.
*/

Route::get('categories', [CategoryController::class, 'index'])->name('api.v1.categories.index');
Route::get('colours', [ColourController::class, 'index'])->name('api.v1.colours.index');

Route::get('products', [ProductController::class, 'index'])->name('api.v1.products.index');
Route::get('search', SearchController::class)->name('api.v1.search');

Route::get('products/{slug}', [ProductController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.show');

Route::get('products/{slug}/related', [ProductController::class, 'related'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.related');

Route::get('products/{slug}/reviews', [ReviewController::class, 'index'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.reviews.index');

// Writing a review is the one authenticated action in the catalogue. It lands
// pending for moderation, so it publishes nothing on its own.
Route::post('products/{slug}/reviews', [ReviewController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:review'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.reviews.store');
