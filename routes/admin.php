<?php

declare(strict_types=1);

use Florex\Admin\Http\Controllers\AuthController;
use Florex\Admin\Http\Controllers\DashboardController;
use Florex\Admin\Http\Controllers\HomeController;
use Florex\Admin\Http\Controllers\ImportController;
use Florex\Admin\Http\Middleware\EnsureAdminSessionIsCurrent;
use Florex\Catalog\Http\Controllers\Admin\CategoryController;
use Florex\Catalog\Http\Controllers\Admin\ColourController;
use Florex\Catalog\Http\Controllers\Admin\ProductController;
use Florex\Catalog\Http\Controllers\Admin\ProductImageController;
use Florex\Catalog\Http\Controllers\Admin\ReviewModerationController;
use Florex\Catalog\Imports\CategoryImporter;
use Florex\Catalog\Imports\ColourImporter;
use Florex\Catalog\Imports\ProductImporter;
use Florex\Delivery\Http\Controllers\Admin\DeliveryCalendarController;
use Florex\Delivery\Http\Controllers\Admin\PincodeController;
use Florex\Delivery\Http\Controllers\Admin\SlotClosureController;
use Florex\Delivery\Http\Controllers\Admin\SlotController;
use Florex\Delivery\Imports\BlackoutDateImporter;
use Florex\Delivery\Imports\PincodeImporter;
use Florex\Delivery\Imports\SlotImporter;
use Florex\Orders\Http\Controllers\Admin\ConfirmOrderController;
use Florex\Orders\Http\Controllers\Admin\OrderActionController;
use Florex\Orders\Http\Controllers\Admin\OrderController;
use Florex\Orders\Http\Controllers\Admin\OrderNoteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
|
| Separate guard (`admin`), separate table (`admin_users`). Customers are
| phone-keyed with no password at all (D4), so staff cannot share that table.
|
| EVERY authenticated route carries an `admin.can:` ability. An admin panel is
| exactly where missing endpoint authorization gets forgotten, and it is on the
| security checklist in CLAUDE.md for that reason. Routes name the ability they
| need, never the role - see Florex\Admin\Enums\AdminAbility.
|
*/

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        // Throttled: this is the only password in FLOREX.
        Route::post('login', [AuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.attempt');
    });

    // Switched off, or given a new password: signed out at the next click.
    Route::middleware(['auth:admin', EnsureAdminSessionIsCurrent::class])->group(function (): void {
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        /*
         * At `/admin/dashboard`, not `/admin`: a content editor may not open
         * the dashboard, so `/admin` picks the page per role.
         */
        Route::get('dashboard', DashboardController::class)
            ->middleware('admin.can:orders.view')
            ->name('dashboard');

        // The first page this role may open. No `admin.can:`: it shows nothing itself.
        Route::get('/', HomeController::class)->name('home');

        /*
         * Business rule 5. New orders are decided (confirmed or cancelled) on
         * the dashboard's New orders card; every order, new or not, is on the
         * All orders list.
         */
        Route::prefix('orders')->name('orders.')->group(function (): void {
            /*
             * The full list and one order in detail. A confirmed order must not
             * vanish from the panel - rule 5 makes confirmation a step, not an
             * end state.
             */
            Route::get('/', [OrderController::class, 'index'])
                ->middleware('admin.can:orders.view')
                ->name('index');

            Route::get('{orderNumber}', [OrderController::class, 'show'])
                ->middleware('admin.can:orders.view')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('show');

            Route::get('{orderNumber}/packing-slip', [OrderController::class, 'packingSlip'])
                ->middleware('admin.can:orders.view')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('packing-slip');

            // A note between staff; the customer never sees it.
            Route::post('{orderNumber}/notes', [OrderNoteController::class, 'store'])
                ->middleware('admin.can:orders.fulfil')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('notes.store');

            Route::post('{orderNumber}/advance', [OrderController::class, 'advance'])
                ->middleware('admin.can:orders.fulfil')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('advance');

            // Cancel (also approves a customer's request), decline a request,
            // and refund a late payment. Money moves only through these.
            Route::post('{orderNumber}/cancel', [OrderActionController::class, 'cancel'])
                ->middleware('admin.can:orders.confirm')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('cancel');
            Route::post('{orderNumber}/decline-cancellation', [OrderActionController::class, 'declineCancellation'])
                ->middleware('admin.can:orders.confirm')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('decline-cancellation');
            Route::post('{orderNumber}/refund-late-payment', [OrderActionController::class, 'refundLatePayment'])
                ->middleware('admin.can:orders.confirm')
                ->where('orderNumber', 'FX[0-9]+')
                ->name('refund-late-payment');

            // Accept a new order (dashboard New orders card, All orders menu).
            // Saying no is the cancel route above, with a reason.
            Route::post('{order}/confirm', ConfirmOrderController::class)
                ->middleware('admin.can:orders.confirm')
                ->whereNumber('order')
                ->name('confirm');
        });

        /*
         * The catalogue. Reading each list is a Livewire table's job - search,
         * sort, server-side pages, CSV/XLSX/XLS export; the routes here are the
         * writes, so validation stays in a Form Request and every write is
         * reachable from a form (EveryAdminWriteRouteIsReachableTest).
         */
        Route::prefix('catalog')->name('catalog.')->middleware('admin.can:catalog.manage')->group(function (): void {
            Route::get('products', [ProductController::class, 'index'])->name('products.index');
            Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('products', [ProductController::class, 'store'])->name('products.store');
            Route::post('products/import', ImportController::class)
                ->defaults('importer', ProductImporter::class)->name('products.import');
            Route::get('products/{product}/edit', [ProductController::class, 'edit'])
                ->whereNumber('product')->name('products.edit');
            Route::patch('products/{product}', [ProductController::class, 'update'])
                ->whereNumber('product')->name('products.update');
            Route::post('products/{product}/toggle', [ProductController::class, 'toggle'])
                ->whereNumber('product')->name('products.toggle');
            Route::post('products/{product}/feature', [ProductController::class, 'feature'])
                ->whereNumber('product')->name('products.feature');
            Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])
                ->whereNumber('product')->name('products.duplicate');
            Route::post('products/{product}/archive', [ProductController::class, 'archive'])
                ->whereNumber('product')->name('products.archive');
            Route::post('products/{product}/restore', [ProductController::class, 'restore'])
                ->whereNumber('product')->name('products.restore');
            Route::delete('products/{product}', [ProductController::class, 'destroy'])
                ->whereNumber('product')->name('products.destroy');

            // The gallery, with SCOPED BINDINGS: an image id from another
            // product 404s. Variants are saved with their product, and
            // ProductRequest refuses one that belongs to another product.
            Route::scopeBindings()->group(function (): void {
                Route::post('products/{product}/images', [ProductImageController::class, 'store'])
                    ->whereNumber('product')->name('products.images.store');
                Route::patch('products/{product}/images/{image}', [ProductImageController::class, 'update'])
                    ->whereNumber(['product', 'image'])->name('products.images.update');
                Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])
                    ->whereNumber(['product', 'image'])->name('products.images.destroy');
            });
            Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::get('categories/create', [CategoryController::class, 'create'])->name('categories.create');
            Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::post('categories/import', ImportController::class)
                ->defaults('importer', CategoryImporter::class)->name('categories.import');
            Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])
                ->whereNumber('category')->name('categories.edit');
            Route::patch('categories/{category}', [CategoryController::class, 'update'])
                ->whereNumber('category')->name('categories.update');
            Route::post('categories/{category}/toggle', [CategoryController::class, 'toggle'])
                ->whereNumber('category')->name('categories.toggle');
            Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
                ->whereNumber('category')->name('categories.destroy');
            Route::get('colours', [ColourController::class, 'index'])->name('colours.index');
            Route::post('colours', [ColourController::class, 'store'])->name('colours.store');
            Route::post('colours/import', ImportController::class)
                ->defaults('importer', ColourImporter::class)->name('colours.import');
            Route::get('colours/{colour}/edit', [ColourController::class, 'edit'])
                ->whereNumber('colour')->name('colours.edit');
            Route::patch('colours/{colour}', [ColourController::class, 'update'])
                ->whereNumber('colour')->name('colours.update');
            Route::post('colours/{colour}/toggle', [ColourController::class, 'toggle'])
                ->whereNumber('colour')->name('colours.toggle');
            Route::delete('colours/{colour}', [ColourController::class, 'destroy'])
                ->whereNumber('colour')->name('colours.destroy');
        });
        /*
         * Review moderation. Every review arrives pending and nothing else can
         * publish one, so this screen is the only path from "submitted" to
         * "visible" - and the only thing that moves a product's public rating.
         */
        /*
         * Delivery configuration - rules 2 and 4. Until these screens existed,
         * serving a new PIN code or widening a slot for a busy weekend meant an
         * INSERT by hand.
         */
        Route::prefix('delivery')->name('delivery.')->middleware('admin.can:delivery.manage')->group(function (): void {
            Route::get('pincodes', [PincodeController::class, 'index'])->name('pincodes');
            Route::post('pincodes', [PincodeController::class, 'store'])->name('pincodes.store');
            Route::post('pincodes/import', ImportController::class)
                ->defaults('importer', PincodeImporter::class)->name('pincodes.import');
            Route::get('pincodes/{pincode}/edit', [PincodeController::class, 'edit'])
                ->whereNumber('pincode')->name('pincodes.edit');
            Route::patch('pincodes/{pincode}', [PincodeController::class, 'update'])
                ->whereNumber('pincode')->name('pincodes.update');
            Route::post('pincodes/{pincode}/toggle', [PincodeController::class, 'toggle'])
                ->whereNumber('pincode')->name('pincodes.toggle');
            Route::delete('pincodes/{pincode}', [PincodeController::class, 'destroy'])
                ->whereNumber('pincode')->name('pincodes.destroy');

            // SERVICE AREAS PAUSED (10-12-2026) - only the Nashik PIN list is served.
            // Route::get('areas', [\Florex\Delivery\Http\Controllers\Admin\ServiceAreaController::class, 'index'])->name('areas');
            // Route::post('areas', [\Florex\Delivery\Http\Controllers\Admin\ServiceAreaController::class, 'store'])->name('areas.store');
            // Route::post('areas/import', ImportController::class)
            //     ->defaults('importer', \Florex\Delivery\Imports\ServiceAreaImporter::class)->name('areas.import');
            // Route::patch('areas/{area}', [\Florex\Delivery\Http\Controllers\Admin\ServiceAreaController::class, 'update'])
            //     ->whereNumber('area')->name('areas.update');
            // Route::post('areas/{area}/toggle', [\Florex\Delivery\Http\Controllers\Admin\ServiceAreaController::class, 'toggle'])
            //     ->whereNumber('area')->name('areas.toggle');

            Route::get('calendar', [DeliveryCalendarController::class, 'calendar'])->name('calendar');
            Route::post('slot-closures', [SlotClosureController::class, 'store'])->name('slot-closures.store');
            Route::delete('slot-closures/{closure}', [SlotClosureController::class, 'destroy'])
                ->whereNumber('closure')->name('slot-closures.destroy');
            Route::get('blackouts', [DeliveryCalendarController::class, 'blackouts'])->name('blackouts');
            Route::post('blackouts', [DeliveryCalendarController::class, 'store'])->name('blackouts.store');
            Route::post('blackouts/import', ImportController::class)
                ->defaults('importer', BlackoutDateImporter::class)->name('blackouts.import');
            Route::delete('blackouts/{blackout}', [DeliveryCalendarController::class, 'destroy'])
                ->whereNumber('blackout')->name('blackouts.destroy');

            Route::get('slots', [SlotController::class, 'index'])->name('slots');
            Route::post('slots', [SlotController::class, 'store'])->name('slots.store');
            Route::post('slots/import', ImportController::class)
                ->defaults('importer', SlotImporter::class)->name('slots.import');
            Route::get('slots/{slot}/edit', [SlotController::class, 'edit'])
                ->whereNumber('slot')->name('slots.edit');
            Route::patch('slots/{slot}', [SlotController::class, 'update'])
                ->whereNumber('slot')->name('slots.update');
            Route::post('slots/{slot}/toggle', [SlotController::class, 'toggle'])
                ->whereNumber('slot')->name('slots.toggle');
            Route::delete('slots/{slot}', [SlotController::class, 'destroy'])
                ->whereNumber('slot')->name('slots.destroy');
        });

        Route::prefix('reviews')->name('reviews.')->middleware('admin.can:catalog.reviews')->group(function (): void {
            Route::get('/', [ReviewModerationController::class, 'index'])->name('queue');

            Route::post('{review}/approve', [ReviewModerationController::class, 'approve'])
                ->whereNumber('review')
                ->name('approve');

            Route::post('{review}/reject', [ReviewModerationController::class, 'reject'])
                ->whereNumber('review')
                ->name('reject');
        });

        require __DIR__.'/admin/payments.php';
        require __DIR__.'/admin/stock.php';
        require __DIR__.'/admin/delivery.php';
        require __DIR__.'/admin/content.php';
        require __DIR__.'/admin/offers.php';
        require __DIR__.'/admin/campaigns.php';
        require __DIR__.'/admin/customers.php';
        require __DIR__.'/admin/questions.php';
        require __DIR__.'/admin/reports.php';
        require __DIR__.'/admin/system.php';
    });
});
