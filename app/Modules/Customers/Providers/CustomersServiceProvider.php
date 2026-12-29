<?php

declare(strict_types=1);

namespace Florex\Customers\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Customers\Http\Livewire\Admin\CustomersReport;
use Florex\Customers\Http\Livewire\Admin\CustomersTable;
use Livewire\Livewire;

class CustomersServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Customers';

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.customers.customers-table', CustomersTable::class);
        Livewire::component('admin.reports.customers', CustomersReport::class);
    }
}
