<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
| Admin - the reports. Required inside the authenticated `admin.` group in
| routes/admin.php. Read and export only, so each is one page and there is no
| write route. Each report's table checks the same ability again on every request
| (App\Support\Admin\Reports\ReportTable).
*/

Route::prefix('reports')->name('reports.')->group(function (): void {
    Route::view('sales', 'admin.reports.show', ['title' => 'Sales', 'report' => 'admin.reports.sales'])
        ->middleware('admin.can:sales.view')->name('sales');
    Route::view('orders', 'admin.reports.show', ['title' => 'Orders', 'report' => 'admin.reports.orders'])
        ->middleware('admin.can:orders.view')->name('orders');
    Route::view('customers', 'admin.reports.show', ['title' => 'Customers', 'report' => 'admin.reports.customers'])
        ->middleware('admin.can:customers.view')->name('customers');
    Route::view('products', 'admin.reports.show', ['title' => 'Products', 'report' => 'admin.reports.products'])
        ->middleware('admin.can:catalog.manage')->name('products');
    Route::view('inventory', 'admin.reports.show', ['title' => 'Inventory', 'report' => 'admin.reports.inventory'])
        ->middleware('admin.can:stock.manage')->name('inventory');
    Route::view('payments', 'admin.reports.show', ['title' => 'Payments', 'report' => 'admin.reports.payments'])
        ->middleware('admin.can:payments.view')->name('payments');
    Route::view('coupons', 'admin.reports.show', ['title' => 'Coupons', 'report' => 'admin.reports.coupons'])
        ->middleware('admin.can:offers.manage')->name('coupons');
    Route::view('delivery', 'admin.reports.show', ['title' => 'Delivery', 'report' => 'admin.reports.delivery'])
        ->middleware('admin.can:delivery.manage')->name('delivery');
});
