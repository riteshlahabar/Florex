<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\ImportController;
use Florex\Content\Http\Controllers\Admin\BannerLinkSearchController;
use Florex\Content\Http\Controllers\Admin\HomeSectionController;
use Florex\Content\Http\Controllers\Admin\MenuController;
use Florex\Content\Http\Controllers\Admin\PageController;
use Florex\Content\Http\Controllers\Admin\SettingsController;
use Florex\Content\Imports\HomeSectionImporter;
use Florex\Content\Imports\MenuItemImporter;
use Florex\Content\Imports\PageImporter;
use Florex\Content\Imports\SettingImporter;
use Florex\Content\Support\SettingVisibility;
use Florex\Notifications\Http\Controllers\Admin\WhatsAppController;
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

    /*
     * Pages and home sections share one shape: list, form,
     * toggle, import. Home sections also move and delete, below.
     */
    $crud = [
        'pages' => [PageController::class, 'page', PageImporter::class],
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

    // Home sections: the list's up / down arrows, and a permanent delete that
    // takes the section's own banner images with it (DeleteHomeSectionAction).
    Route::post('home/{section}/move/{direction}', [HomeSectionController::class, 'move'])
        ->whereNumber('section')->whereIn('direction', ['up', 'down'])->name('home.move');
    Route::delete('home/{section}', [HomeSectionController::class, 'destroy'])->whereNumber('section')->name('home.destroy');

    // A banner button's product / category dropdown on the banner slider form.
    Route::get('home/link-targets', BannerLinkSearchController::class)->name('home.link-targets');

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
    // No list of its own: the sidebar lists the groups, so this opens the first.
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::get('import-export', [SettingsController::class, 'sheet'])->name('sheet');
    Route::post('import', ImportController::class)
        ->defaults('importer', SettingImporter::class)->name('import');

    // Before the {group} routes: a literal path must not be read as a group.
    Route::post('test-mail', [SettingsController::class, 'testMail'])->name('test-mail');

    Route::get('whatsapp/status', [WhatsAppController::class, 'status'])->name('whatsapp.status');
    Route::post('whatsapp/disconnect', [WhatsAppController::class, 'disconnect'])->name('whatsapp.disconnect');

    // A group in SettingVisibility::HIDDEN matches neither route, so its URL is a 404.
    $group = SettingVisibility::groupPattern();
    Route::get('{group}', [SettingsController::class, 'edit'])->where('group', $group)->name('edit');
    Route::patch('{group}', [SettingsController::class, 'update'])->where('group', $group)->name('update');
});
