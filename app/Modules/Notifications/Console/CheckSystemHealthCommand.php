<?php

declare(strict_types=1);

namespace Florex\Notifications\Console;

use Florex\Notifications\Actions\CheckSystemHealthAction;
use Florex\Notifications\Actions\SendSystemAlertAction;
use Florex\Notifications\Data\HealthFinding;
use Florex\Notifications\Support\SystemAlerts;
use Illuminate\Console\Command;

/**
 * The health check, every five minutes from the scheduler. By hand it also
 * shows what it found, and can prove that the emails arrive.
 */
class CheckSystemHealthCommand extends Command
{
    protected $signature = 'florex:monitor:check {--test-email : Send a test email to the staff alert addresses and check nothing}';

    protected $description = 'Check the scheduler, queue worker, backups and refunds, and email staff about problems';

    public function handle(CheckSystemHealthAction $check, SendSystemAlertAction $send): int
    {
        if ($this->option('test-email')) {
            return $this->sendTest($send);
        }

        $findings = $check->handle();

        $this->table(['Check', 'State', 'Detail'], array_map(fn (HealthFinding $finding): array => [
            $finding->label,
            $finding->isGood() ? 'ok' : 'PROBLEM',
            $finding->detail,
        ], $findings));

        $problems = array_filter($findings, fn (HealthFinding $finding): bool => ! $finding->isGood());

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }

    private function sendTest(SendSystemAlertAction $send): int
    {
        if ($send->handle(SystemAlerts::test())) {
            $this->info('Sent. Check the inbox, and the spam folder too.');

            return self::SUCCESS;
        }

        $this->error('Not sent. Check Settings > Mail and Settings > Alerts and reminders; the reason is in storage/logs. On a local machine MONITORING_ENABLED must be true.');

        return self::FAILURE;
    }
}
