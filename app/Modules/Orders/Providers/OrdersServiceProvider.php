<?php

declare(strict_types=1);

namespace Florex\Orders\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Catalog\Contracts\VerifiesPurchase;
use Florex\Orders\Console\ExpireUnpaidOrdersCommand;
use Florex\Orders\Console\SeparateOrderStatusesCommand;
use Florex\Orders\Http\Livewire\Admin\ConfirmationQueueTable;
use Florex\Orders\Http\Livewire\Admin\OrdersTable;
use Florex\Orders\Http\Livewire\Storefront\CheckoutForm;
use Florex\Orders\Services\OrderPurchaseVerifier;
use Florex\Orders\Support\ReviewedProducts;
use Illuminate\Console\Scheduling\Schedule;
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

        // One reviewed-products read per request for the API's order items.
        $this->app->scoped(ReviewedProducts::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.orders.orders-table', OrdersTable::class);
        Livewire::component('admin.orders.confirmation-queue-table', ConfirmationQueueTable::class);
        Livewire::component('storefront.checkout-form', CheckoutForm::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireUnpaidOrdersCommand::class, SeparateOrderStatusesCommand::class]);
        }

        $this->registerSchedule();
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
