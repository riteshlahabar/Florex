<?php

declare(strict_types=1);

namespace Florex\Notifications\Listeners;

use Florex\Notifications\Actions\SendSystemAlertAction;
use Florex\Notifications\Support\SystemAlerts;
use Florex\Payments\Events\RefundNotSent;

/**
 * One email for each refund, repeated daily by the health check while it waits.
 */
class AlertRefundNotSent
{
    public function __construct(private readonly SendSystemAlertAction $send) {}

    public function handle(RefundNotSent $event): void
    {
        $this->send->handle(SystemAlerts::refundNotSent($event->refund));
    }
}
