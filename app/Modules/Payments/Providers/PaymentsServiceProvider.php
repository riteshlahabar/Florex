<?php

declare(strict_types=1);

namespace Florex\Payments\Providers;

use App\Support\Modules\ModuleServiceProvider;
use Florex\Payments\Console\ReconcilePaymentsCommand;
use Florex\Payments\Contracts\PaymentGateway;
use Florex\Payments\Http\Livewire\Admin\PaymentsReport;
use Florex\Payments\Http\Livewire\Admin\PaymentsTable;
use Florex\Payments\Services\RazorpayGateway;
use Illuminate\Console\Scheduling\Schedule;
use Livewire\Livewire;

class PaymentsServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Payments';

    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, RazorpayGateway::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('admin.payments.payments-table', PaymentsTable::class);
        Livewire::component('admin.reports.payments', PaymentsReport::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcilePaymentsCommand::class]);
        }

        $this->registerSchedule();
    }

    /**
     * On top of these, ExpireUnpaidOrdersAction checks each order itself just
     * before expiring it.
     */
    private function registerSchedule(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(ReconcilePaymentsCommand::class)->everyFiveMinutes()->withoutOverlapping();
            $schedule->command(ReconcilePaymentsCommand::class, ['--all'])->hourly()->withoutOverlapping();
        });
    }
}
