<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\ImportController;
use Florex\Delivery\Http\Controllers\Admin\DeliveryStaffController;
use Florex\Delivery\Imports\DeliveryStaffImporter;
use Florex\Orders\Http\Controllers\Admin\DeliveryAssignmentController;
use Florex\Orders\Http\Controllers\Admin\DeliveryOutcomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin - delivery staff, deliveries and what became of them
|--------------------------------------------------------------------------
|
| Required from routes/admin.php inside the authenticated `admin.` group.
| The staff records and the deliveries screen need delivery.manage, as the rest
| of the Delivery section does. Anything that moves an order needs
| orders.fulfil, as every other status change does.
|
*/

Route::prefix('delivery')->name('delivery.')->group(function (): void {
    Route::middleware('admin.can:delivery.manage')->group(function (): void {
        Route::get('deliveries', [DeliveryAssignmentController::class, 'index'])->name('deliveries');

        Route::get('staff', [DeliveryStaffController::class, 'index'])->name('staff');
        Route::post('staff', [DeliveryStaffController::class, 'store'])->name('staff.store');
        Route::post('staff/import', ImportController::class)
            ->defaults('importer', DeliveryStaffImporter::class)->name('staff.import');
        Route::get('staff/{staff}/edit', [DeliveryStaffController::class, 'edit'])
            ->whereNumber('staff')->name('staff.edit');
        Route::patch('staff/{staff}', [DeliveryStaffController::class, 'update'])
            ->whereNumber('staff')->name('staff.update');
        Route::post('staff/{staff}/toggle', [DeliveryStaffController::class, 'toggle'])
            ->whereNumber('staff')->name('staff.toggle');
        Route::delete('staff/{staff}', [DeliveryStaffController::class, 'destroy'])
            ->whereNumber('staff')->name('staff.destroy');
    });

    Route::post('deliveries/assign', [DeliveryAssignmentController::class, 'assignMany'])
        ->middleware('admin.can:orders.fulfil')
        ->name('deliveries.assign');
});

Route::prefix('orders/{orderNumber}')->name('orders.')->middleware('admin.can:orders.fulfil')
    ->where(['orderNumber' => 'FX[0-9]+'])->group(function (): void {
        Route::post('assign-delivery', [DeliveryAssignmentController::class, 'assign'])->name('assign-delivery');
        Route::post('delivered', [DeliveryOutcomeController::class, 'delivered'])->name('delivered');
        Route::post('delivery-failed', [DeliveryOutcomeController::class, 'failed'])->name('delivery-failed');
        Route::post('retry-delivery', [DeliveryOutcomeController::class, 'retry'])->name('retry-delivery');
        Route::post('reschedule-delivery', [DeliveryOutcomeController::class, 'reschedule'])->name('reschedule-delivery');
    });
