<?php

declare(strict_types=1);

namespace Florex\Payments\Jobs;

use Florex\Payments\Actions\HandleWebhookEventAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Handles one stored webhook event. An event is marked processed only when it
 * succeeded, so a failure can be run again by the queue, by `queue:retry` or by
 * Razorpay delivering it once more.
 */
class ProcessWebhookEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(public readonly int $webhookEventId) {}

    /**
     * @return array<int, int> seconds
     */
    public function backoff(): array
    {
        return [10, 60, 300, 900];
    }

    public function handle(HandleWebhookEventAction $handleEvent): void
    {
        $handleEvent->handle($this->webhookEventId);
    }
}
