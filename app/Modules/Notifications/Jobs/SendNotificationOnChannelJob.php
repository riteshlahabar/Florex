<?php

declare(strict_types=1);

namespace Florex\Notifications\Jobs;

use Florex\Notifications\Actions\RenderTemplateAction;
use Florex\Notifications\Actions\ResolveChannelsAction;
use Florex\Notifications\Channels\ChannelRegistry;
use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Enums\NotificationLogStatus;
use Florex\Notifications\Repositories\NotificationLogRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Delivers one notification on one channel.
 *
 * One job per channel is the design: a bounced email must not stop the SMS, and
 * a single job covering every channel would, on retry, re-send the ones that
 * had already succeeded.
 *
 * **A driver failure is caught, not rethrown.** The log row records it and the
 * job completes. Letting it bubble would retry the send, and the already-claimed
 * idempotency key means the retry could never deliver anything - it would only
 * fill `failed_jobs` with work that cannot succeed. Making a specific channel
 * retryable (a gateway timeout, say) is a deliberate change that has to release
 * the log row first.
 */
class SendNotificationOnChannelJob implements ShouldQueue
{
    use Queueable;

    /** Once: after a crash nobody can tell whether the message had left. */
    public int $tries = 1;

    public function __construct(
        private readonly NotificationContext $context,
        private readonly NotificationChannel $channel,
        private readonly int $logId,
    ) {}

    public function handle(
        ChannelRegistry $channels,
        NotificationLogRepository $logs,
        RenderTemplateAction $renderTemplate,
        ResolveChannelsAction $resolveChannels,
    ): void {
        $log = $logs->find($this->logId);

        // Already dealt with: the queue handed the same job out twice.
        if ($log === null || $log->status !== NotificationLogStatus::Queued) {
            return;
        }

        // Somebody who unsubscribed while this waited in the queue gets nothing.
        if ($this->context->event->isPromotional()
            && ! in_array($this->channel, $resolveChannels->handle($this->context), true)) {
            $logs->markFailed($log, 'The customer no longer wants these messages.');

            return;
        }

        $message = $renderTemplate->handle($this->context, $this->channel);

        if ($message === null) {
            $logs->markFailed($log, 'No active template for this event and channel.');

            return;
        }

        try {
            $providerMessageId = $channels->driver($this->channel)->send($this->context, $message);
        } catch (Throwable $e) {
            $logs->markFailed($log, mb_substr($e->getMessage(), 0, 1000));

            return;
        }

        $logs->markSent($log, $providerMessageId);
    }

    /**
     * The job itself broke, so the row must not read as waiting for ever.
     */
    public function failed(?Throwable $exception): void
    {
        $logs = app(NotificationLogRepository::class);
        $log = $logs->find($this->logId);

        if ($log?->status === NotificationLogStatus::Queued) {
            $logs->markFailed($log, 'The message could not be sent.');
        }
    }
}
