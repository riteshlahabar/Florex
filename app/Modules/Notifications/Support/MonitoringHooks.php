<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Notifications\Actions\ReportUnexpectedErrorAction;
use Florex\Notifications\Actions\WatchSchedulerAction;
use Florex\Notifications\Console\CheckSystemHealthCommand;
use Florex\Notifications\Listeners\AlertFailedJob;
use Florex\Notifications\Listeners\AlertRefundNotSent;
use Florex\Payments\Events\RefundNotSent;
use Illuminate\Console\Command;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\Looping;

/**
 * Where monitoring is tied into Laravel. Every hook is wrapped and silent:
 * watching the shop must never break it. Errors themselves arrive through
 * bootstrap/app.php.
 */
class MonitoringHooks
{
    /** The worker loops every few seconds; once a minute is enough to write down. */
    private const WORKER_BEAT_SECONDS = 60;

    private int $workerBeatAt = 0;

    public function __construct(
        private readonly Application $app,
        private readonly Dispatcher $events,
    ) {}

    public function register(): void
    {
        $this->quietly(JobExceptionOccurred::class, fn (JobExceptionOccurred $event) => $this->app->make(ReportUnexpectedErrorAction::class)->leaveToTheQueue($event->exception));
        $this->quietly(JobFailed::class, fn (JobFailed $event) => $this->app->make(AlertFailedJob::class)->handle($event));
        $this->quietly(RefundNotSent::class, fn (RefundNotSent $event) => $this->app->make(AlertRefundNotSent::class)->handle($event));
        $this->quietly(Looping::class, fn () => $this->beatWorker());
        $this->quietly(ScheduledTaskFailed::class, fn (ScheduledTaskFailed $event) => $this->leaveToTheCommand($event));

        if (! $this->app->runningInConsole()) {
            $this->app->terminating(function (): void {
                rescue(fn () => $this->app->make(WatchSchedulerAction::class)->handle(), report: false);
            });
        }
    }

    public function schedule(Schedule $schedule): void
    {
        $schedule->call(function (): void {
            $this->app->make(Heartbeats::class)->beat(Heartbeats::SCHEDULER);
        })->name('florex:monitor:beat')->everyMinute();

        $schedule->command(CheckSystemHealthCommand::class)->everyFiveMinutes()->withoutOverlapping(30);
    }

    /**
     * Code 1 is a command that ended by itself. Any other is one that was cut
     * off, and of that only the scheduler can tell.
     */
    private function leaveToTheCommand(ScheduledTaskFailed $event): void
    {
        if (! $event->task instanceof CallbackEvent && $event->task->exitCode === Command::FAILURE) {
            $this->app->make(ReportUnexpectedErrorAction::class)->leaveToTheCommand($event->exception);
        }
    }

    /**
     * Returns nothing: a `false` from a Looping listener would pause the worker.
     *
     * @param  class-string  $event
     */
    private function quietly(string $event, callable $hook): void
    {
        $this->events->listen($event, function (object $payload) use ($hook): void {
            rescue(fn () => $hook($payload), report: false);
        });
    }

    private function beatWorker(): void
    {
        if (time() - $this->workerBeatAt >= self::WORKER_BEAT_SECONDS) {
            $this->workerBeatAt = time();
            $this->app->make(Heartbeats::class)->beat(Heartbeats::WORKER);
        }
    }
}
