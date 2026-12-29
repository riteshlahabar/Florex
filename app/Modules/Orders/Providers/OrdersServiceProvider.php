<?php

declare(strict_types=1);

namespace Florex\Orders\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Contracts\VerifiesPurchase;
use Florex\Delivery\Actions\ListAssignableStaffAction;
use Florex\Delivery\Contracts\ResolvesDeliveryLimits;
use Florex\Delivery\Repositories\SlotRepository;
use Florex\Orders\Console\ExpireUnpaidOrdersCommand;
use Florex\Orders\Console\SeparateOrderStatusesCommand;
use Florex\Orders\Http\Livewire\Admin\DeliveriesReport;
use Florex\Orders\Http\Livewire\Admin\DeliveriesTable;
use Florex\Orders\Http\Livewire\Admin\OrdersReport;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Http\Livewire\Admin\ProductsReport;
use Florex\Orders\Http\Livewire\Admin\SalesReport;
use Florex\Orders\Http\Livewire\Storefront\CheckoutForm;
use Florex\Orders\Services\CatalogDeliveryLimits;
use Florex\Orders\Services\OrderPurchaseVerifier;
use Florex\Orders\Support\ReviewedProducts;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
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
        // The same for Delivery's question about which products are booked.
        $this->app->bind(ResolvesDeliveryLimits::class, CatalogDeliveryLimits::class);

        // One reviewed-products read per request for the API's order items.
        $this->app->scoped(ReviewedProducts::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.orders.orders-table', OrdersTable::class);
        Livewire::component('admin.orders.deliveries-table', DeliveriesTable::class);
        Livewire::component('admin.reports.sales', SalesReport::class);
        Livewire::component('admin.reports.orders', OrdersReport::class);
        Livewire::component('admin.reports.products', ProductsReport::class);
        Livewire::component('admin.reports.delivery', DeliveriesReport::class);
        Livewire::component('storefront.checkout-form', CheckoutForm::class);

        $this->registerDeliveryChoices();

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireUnpaidOrdersCommand::class, SeparateOrderStatusesCommand::class]);
        }

        $this->registerSchedule();
    }

    /**
     * The people and slots the delivery popups offer. A composer, because those
     * popups sit on several pages; the Actions check the choice again.
     */
    private function registerDeliveryChoices(): void
    {
        View::composer(
            ['admin.orders.modals.assign-delivery', 'admin.delivery.partials.assign-many'],
            fn (ViewContract $view) => $view->with('deliveryStaff', app(ListAssignableStaffAction::class)->handle()),
        );
        View::composer(
            'admin.orders.modals.delivery',
            fn (ViewContract $view) => $view->with('deliverySlots', app(SlotRepository::class)->active()),
        );
    }

    /**
     * Unpaid orders expire every minute so a held slot or coupon use is never
     * out of reach for long. `withoutOverlapping` keeps a slow tick from
     * racing the next one.
     */
    private function registerSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(ExpireUnpaidOrdersCommand::class)
                ->everyMinute()
                ->withoutOverlapping();
        });
    }
}
