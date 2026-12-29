<?php

declare(strict_types=1);

namespace Tests\Feature\Notifications;

use Exception;
use Florex\Notifications\Mail\TemplatedMail;
use Florex\Notifications\Support\MonitoringHooks;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

/**
 * The health check and the backup email staff themselves and then end with code
 * 1. The scheduler reports that code as an error, which was a second email.
 */
class ScheduledCommandAlertTest extends NotificationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['monitoring.enabled' => true, 'monitoring.cache_store' => 'array']);
        app(MonitoringHooks::class)->register();
        $this->configureAlertRecipients('staff@florex.test');
    }

    public function test_a_command_that_told_staff_itself_gives_no_second_email(): void
    {
        $this->endScheduledCommand(1);

        Mail::assertNothingSent();
    }

    public function test_a_command_that_was_cut_off_is_still_reported(): void
    {
        $this->endScheduledCommand(137);

        Mail::assertSent(TemplatedMail::class, 1);
    }

    /**
     * What Laravel's scheduler does after a command, without running one.
     */
    private function endScheduledCommand(int $exitCode): void
    {
        $task = app(Schedule::class)->command('florex:monitor:check');
        $task->exitCode = $exitCode;
        $error = new Exception("Scheduled command failed with exit code [{$exitCode}].");

        event(new ScheduledTaskFailed($task, $error));
        report($error);
    }
}
