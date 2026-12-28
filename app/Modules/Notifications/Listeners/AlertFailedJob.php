<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendSystemAlertAction;
use Florex\Notifications\Support\ErrorSummary;
use Florex\Notifications\Support\SystemAlerts;
use Florex\Payments\Jobs\SendRefundJob;
use Illuminate\Queue\Events\JobFailed;

/**
 * A queued job is out of tries. A refund has its own email, with the order in it.
 */
class AlertFailedJob
{
    public function __construct(private readonly SendSystemAlertAction $send) {}

    public function handle(JobFailed $event): void
    {
        $job = $event->job->resolveName();

        if ($job !== SendRefundJob::class) {
            $this->send->handle(SystemAlerts::failedJob(class_basename($job), ErrorSummary::of($event->exception)));
        }
    }
}
