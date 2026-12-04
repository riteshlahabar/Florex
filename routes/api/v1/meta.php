<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AppVersionController;
use Illuminate\Support\Facades\Route;

/*
| App meta. Public, and deliberately dependency-free: the version gate has to
| answer even when the client is too old to call anything else.
*/

Route::get('app/version', AppVersionController::class)->name('api.v1.app.version');
