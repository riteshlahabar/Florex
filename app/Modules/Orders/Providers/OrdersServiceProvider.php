<?php

declare(strict_types=1);

namespace Florex\Orders\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Contracts\VerifiesPurchase;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Http\Livewire\Storefront\CheckoutForm;
use Florex\Orders\Services\OrderPurchaseVerifier;
use Livewire\Livewire;

class OrdersServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Orders';

    /**
     * Catalog declares the purchase-verification contract it needs for verified
     * review badges; Orders is what can answer it. Binding it here keeps the
     * module dependency pointing Orders -> Catalog only.
     */
    public function register(): void
    {
        $this->app->bind(VerifiesPurchase::class, OrderPurchaseVerifier::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.orders.orders-table', OrdersTable::class);
        Livewire::component('storefront.checkout-form', CheckoutForm::class);
    }
}
