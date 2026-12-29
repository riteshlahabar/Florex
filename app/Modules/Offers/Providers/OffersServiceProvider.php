<?php

declare(strict_types=1);

namespace Florex\Offers\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Offers\Http\Livewire\Admin\CouponProductPicker;
use Florex\Offers\Http\Livewire\Admin\CouponsReport;
use Florex\Offers\Http\Livewire\Admin\CouponsTable;
use Florex\Offers\Http\Livewire\Admin\OfferProductPicker;
use Florex\Offers\Http\Livewire\Admin\OffersTable;
use Livewire\Livewire;

class OffersServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Offers';

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.offers.coupons-table', CouponsTable::class);
        Livewire::component('admin.reports.coupons', CouponsReport::class);
        Livewire::component('admin.offers.offers-table', OffersTable::class);
        Livewire::component('admin.offers.offer-product-picker', OfferProductPicker::class);
        Livewire::component('admin.offers.coupon-product-picker', CouponProductPicker::class);
    }
}
