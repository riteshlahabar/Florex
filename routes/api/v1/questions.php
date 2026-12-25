<?php

declare(strict_types=1);

use Florex\Catalog\Enums\ReportTarget;
use Florex\Catalog\Http\Controllers\Api\QuestionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Product questions, and reports of reviews, questions and answers
|--------------------------------------------------------------------------
|
| Reading is public; writing needs a signed-in customer.
|
*/

Route::get('products/{slug}/questions', [QuestionController::class, 'index'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.questions.index');

Route::post('products/{slug}/questions', [QuestionController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:question'])
    ->where('slug', '[a-z0-9-]+')
    ->name('api.v1.products.questions.store');

Route::post('products/{slug}/report/{target}/{id}', [QuestionController::class, 'report'])
    ->middleware(['auth:sanctum', 'throttle:report'])
    ->where(['slug' => '[a-z0-9-]+', 'target' => ReportTarget::pattern(), 'id' => '[0-9]{1,18}'])
    ->name('api.v1.products.report');
