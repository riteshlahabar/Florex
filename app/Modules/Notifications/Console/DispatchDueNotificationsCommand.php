<?php

declare(strict_types=1);

namespace Florex\Notifications\Console;

use Florex\Notifications\Actions\DispatchDueNotificationsAction;
use Illuminate\Console\Command;

/**
 * The scheduler's entry point for due reminders.
 *
 * Registered on the schedule by the module's own ServiceProvider, every five
 * minutes, with `withoutOverlapping` - never run the scheduler on more than one
 * host without locking, or every reminder sends twice.
 */
class DispatchDueNotificationsCommand extends Command
{
    protected $signature = 'florex:notifications:dispatch-due';

    protected $description = 'Queue the scheduled notifications whose send time has passed';

    public function handle(DispatchDueNotificationsAction $dispatchDue): int
    {
        $count = $dispatchDue->handle();

        $this->info($count === 0
            ? 'Nothing was due.'
            : "Dispatched {$count} scheduled notification(s).");

        return self::SUCCESS;
    }
}
