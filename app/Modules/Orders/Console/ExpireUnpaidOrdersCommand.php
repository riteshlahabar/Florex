<?php

declare(strict_types=1);

namespace Florex\Orders\Console;

use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Illuminate\Console\Command;

/**
 * The scheduler's entry point for the payment window: unpaid orders expire.
 * Registered every minute with `withoutOverlapping` by the Orders
 * ServiceProvider; needs the server's `schedule:run` cron like every other
 * scheduled task.
 */
class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'florex:orders:expire-unpaid';

    protected $description = 'Expire unpaid online orders past the payment window';

    public function handle(ExpireUnpaidOrdersAction $expire): int
    {
        $count = $expire->handle();

        $this->info($count === 0 ? 'Nothing to expire.' : "Expired {$count} unpaid order(s).");

        return self::SUCCESS;
    }
}
