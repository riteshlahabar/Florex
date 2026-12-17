<?php

declare(strict_types=1);

namespace Florex\Orders\Console;

use Florex\Orders\Actions\SeparateOrderStatusesAction;
use Illuminate\Console\Command;

/**
 * Maps existing orders to the separate order + payment statuses. Run after the
 * 2026_12_13 migration, with --dry-run first, and only with a backup in hand.
 */
class SeparateOrderStatusesCommand extends Command
{
    protected $signature = 'florex:orders:separate-statuses {--dry-run : Report what would change and write nothing}';

    protected $description = 'Rewrite existing orders to the separate order status and payment status';

    public function handle(SeparateOrderStatusesAction $separate): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $this->confirm('This rewrites order rows. Is a database backup in place?')) {
            $this->warn('Nothing changed.');

            return self::FAILURE;
        }

        $report = $separate->handle($dryRun);

        $this->info($dryRun ? 'DRY RUN - nothing was written.' : 'Orders updated.');

        if ($report['mappings'] === []) {
            $this->line('No orders need mapping.');
        } else {
            $this->table(
                ['old status / payment -> new status / payment', 'orders'],
                array_map(fn (string $key, int $count): array => [$key, $count], array_keys($report['mappings']), $report['mappings']),
            );
        }

        if ($report['skipped'] > 0) {
            $this->warn("{$report['skipped']} order(s) changed while running and were skipped - run again.");
        }

        if ($report['failed_with_coupon'] > 0) {
            $this->warn("{$report['failed_with_coupon']} failed-payment order(s) still hold a coupon use. Not released automatically - review before releasing.");
        }

        return self::SUCCESS;
    }
}
