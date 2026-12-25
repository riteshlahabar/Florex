<?php

declare(strict_types=1);

namespace Florex\Delivery\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Delivery\Http\Livewire\Admin\BlackoutDatesTable;
use Florex\Delivery\Http\Livewire\Admin\DeliveryStaffTable;
use Florex\Delivery\Http\Livewire\Admin\PincodesTable;
use Florex\Delivery\Http\Livewire\Admin\SlotsTable;
use Livewire\Livewire;

class DeliveryServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Delivery';

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.delivery.pincodes-table', PincodesTable::class);
        // SERVICE AREAS PAUSED: Livewire::component('admin.delivery.service-areas-table', \Florex\Delivery\Http\Livewire\Admin\ServiceAreasTable::class);
        Livewire::component('admin.delivery.slots-table', SlotsTable::class);
        Livewire::component('admin.delivery.blackout-dates-table', BlackoutDatesTable::class);
        Livewire::component('admin.delivery.delivery-staff-table', DeliveryStaffTable::class);
    }
}
