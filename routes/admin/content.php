<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\ImportController;
use Florex\Content\Http\Controllers\Admin\BannerController;
use Florex\Content\Http\Controllers\Admin\FaqController;
use Florex\Content\Http\Controllers\Admin\HomeSectionController;
use Florex\Content\Http\Controllers\Admin\MediaController;
use Florex\Content\Http\Controllers\Admin\MenuController;
use Florex\Content\Http\Controllers\Admin\PageController;
use Florex\Content\Http\Controllers\Admin\SettingsController;
use Florex\Content\Imports\BannerImporter;
use Florex\Content\Imports\FaqImporter;
use Florex\Content\Imports\HomeSectionImporter;
use Florex\Content\Imports\MenuItemImporter;
use Florex\Content\Imports\PageImporter;
use Florex\Content\Imports\SettingImporter;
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
        'home' => [HomeSectionController::class, 'section', HomeSectionImporter::class],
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

    // Menus: fixed locations, admin-owned links. A link can be deleted -
    // nothing references a menu item.
    Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
    Route::patch('menus/{menu}', [MenuController::class, 'rename'])->whereNumber('menu')->name('menus.rename');
    Route::get('menus/links/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('menus/links', [MenuController::class, 'store'])->name('menus.store');
    Route::post('menus/links/import', ImportController::class)
        ->defaults('importer', MenuItemImporter::class)->name('menus.import');
    Route::get('menus/links/{item}/edit', [MenuController::class, 'edit'])->whereNumber('item')->name('menus.edit');
    Route::patch('menus/links/{item}', [MenuController::class, 'update'])->whereNumber('item')->name('menus.update');
    Route::delete('menus/links/{item}', [MenuController::class, 'destroy'])->whereNumber('item')->name('menus.destroy');
});

/*
 * Settings carry the shop's rules (lead time, cancellation cut-off), so they
 * sit behind their own ability - a content editor cannot change them.
 */
Route::prefix('content/settings')->name('content.settings.')->middleware('admin.can:settings.manage')->group(function (): void {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::post('import', ImportController::class)
        ->defaults('importer', SettingImporter::class)->name('import');

    // Before the {group} routes: a literal path must not be read as a group.
    Route::post('test-mail', [SettingsController::class, 'testMail'])->name('test-mail');

    Route::get('{group}', [SettingsController::class, 'edit'])->where('group', '[a-z_]+')->name('edit');
    Route::patch('{group}', [SettingsController::class, 'update'])->where('group', '[a-z_]+')->name('update');
});
