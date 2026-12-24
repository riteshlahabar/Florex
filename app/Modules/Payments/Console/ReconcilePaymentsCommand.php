<?php

declare(strict_types=1);

namespace Florex\Payments\Console;

use Florex\Payments\Actions\ReconcilePaymentsAction;
use Illuminate\Console\Command;

/**
 * The scheduler's entry point for payment reconciliation: every five minutes
 * for orders still waiting, hourly with `--all` for the ended ones too.
 */
class ReconcilePaymentsCommand extends Command
{
    protected $signature = 'florex:payments:reconcile {--all : Also check orders that expired or were cancelled}';

    protected $description = 'Ask Razorpay about payments that were never verified';

    public function handle(ReconcilePaymentsAction $reconcile): int
    {
        $count = $reconcile->handle(includeEnded: (bool) $this->option('all'));

        $this->info($count === 0 ? 'Nothing to settle.' : "Settled {$count} payment(s).");

        return self::SUCCESS;
    }
}
