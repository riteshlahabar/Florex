<?php

declare(strict_types=1);

namespace Florex\Orders\Console;

use Florex\Orders\Actions\ExpireUnpaidOrdersAction;
use Florex\Orders\Actions\RejectUnapprovedCodOrdersAction;
use Illuminate\Console\Command;

/**
 * The scheduler's entry point for order time limits: unpaid online orders
 * expire, unapproved COD orders are rejected. Registered every minute
 * with `withoutOverlapping` by the Orders ServiceProvider; needs the server's
 * `schedule:run` cron like every other scheduled task.
 */
class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'florex:orders:expire-unpaid';

    protected $description = 'Expire unpaid online orders and reject unapproved COD orders past their windows';

    public function handle(ExpireUnpaidOrdersAction $expire, RejectUnapprovedCodOrdersAction $rejectCod): int
    {
        $count = $expire->handle();
        $codCount = $rejectCod->handle();

        $this->info($count === 0 ? 'Nothing to expire.' : "Expired {$count} unpaid order(s).");

        if ($codCount > 0) {
            $this->info("Rejected {$codCount} unapproved COD order(s).");
        }

        return self::SUCCESS;
    }
}
