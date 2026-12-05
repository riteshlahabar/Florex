<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\ImportController;
use Florex\Content\Http\Controllers\Admin\BannerController;
use Florex\Content\Http\Controllers\Admin\FaqController;
use Florex\Content\Http\Controllers\Admin\MediaController;
use Florex\Content\Http\Controllers\Admin\PageController;
use Florex\Content\Imports\BannerImporter;
use Florex\Content\Imports\FaqImporter;
use Florex\Content\Imports\PageImporter;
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

    /*
     * Pages, FAQs and banners share one shape: list, form, toggle, import.
     * None has a delete - see each controller for why.
     */
    $crud = [
        'pages' => [PageController::class, 'page', PageImporter::class],
        'faqs' => [FaqController::class, 'faq', FaqImporter::class],
        'banners' => [BannerController::class, 'banner', BannerImporter::class],
    ];

    foreach ($crud as $path => [$controller, $param, $importer]) {
        Route::get($path, [$controller, 'index'])->name("{$path}.index");
        Route::get("{$path}/create", [$controller, 'create'])->name("{$path}.create");
        Route::post($path, [$controller, 'store'])->name("{$path}.store");
        Route::post("{$path}/import", ImportController::class)
            ->defaults('importer', $importer)->name("{$path}.import");
        Route::get("{$path}/{{$param}}/edit", [$controller, 'edit'])->whereNumber($param)->name("{$path}.edit");
        Route::patch("{$path}/{{$param}}", [$controller, 'update'])->whereNumber($param)->name("{$path}.update");
        Route::post("{$path}/{{$param}}/toggle", [$controller, 'toggle'])->whereNumber($param)->name("{$path}.toggle");
    }
});
