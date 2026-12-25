<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\AdminUserController;
use Illuminate\Support\Facades\Route;

/*
| Admin - who may use this panel. Required inside the authenticated `admin.`
| group in routes/admin.php.
*/

Route::prefix('system')->name('system.')->middleware('admin.can:admins.manage')->group(function (): void {
    Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('users/{adminUser}/edit', [AdminUserController::class, 'edit'])->whereNumber('adminUser')->name('users.edit');
    Route::patch('users/{adminUser}', [AdminUserController::class, 'update'])->whereNumber('adminUser')->name('users.update');
    Route::post('users/{adminUser}/toggle', [AdminUserController::class, 'toggle'])->whereNumber('adminUser')->name('users.toggle');
    Route::delete('users/{adminUser}', [AdminUserController::class, 'destroy'])->whereNumber('adminUser')->name('users.destroy');
});
