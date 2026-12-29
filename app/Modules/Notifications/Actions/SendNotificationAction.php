<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Data\NotificationContext;
use Florex\Notifications\Enums\NotificationChannel;
use Florex\Notifications\Jobs\SendNotificationOnChannelJob;
use Florex\Notifications\Repositories\NotificationLogRepository;
use Illuminate\Support\Facades\DB;

/**
 * The single entry point for sending anything.
 *
 * Every listener, the scheduler and the admin all arrive here. The sequence is:
 *
 * 1. resolve the channels the event reaches for this recipient
 * 2. claim an idempotency key per channel - an already-logged send is skipped,
 *    which is what makes a queue retry safe
 * 3. queue one job per channel
 *
 * **One job per channel, not one job for all of them.** A bounced email must
 * not stop the SMS, and a single job that threw halfway would retry the
 * channels that had already succeeded. Isolation is the point.
 *
 * Nothing is sent inline: a customer paying must never wait on an SMS gateway.
 */
class SendNotificationAction
{
    public function __construct(
        private readonly ResolveChannelsAction $resolveChannels,
        private readonly NotificationLogRepository $logs,
    ) {}

    /**
     * @param  array<int, NotificationChannel>|null  $only  a campaign's own channels; null for every channel of the event
     * @return array<int, NotificationChannel> the channels actually queued
     */
    public function handle(NotificationContext $context, ?array $only = null): array
    {
        $queued = [];

        foreach ($this->resolveChannels->handle($context) as $channel) {
            if ($only !== null && ! in_array($channel, $only, true)) {
                continue;
            }

            if ($this->queue($context, $channel)) {
                $queued[] = $channel;
            }
        }

        return $queued;
    }

    /**
     * The key and the job together or not at all: a process stopped between the
     * two would leave a message that waits for ever and that nobody can send again.
     *
     * @return bool false when this exact send is already logged
     */
    private function queue(NotificationContext $context, NotificationChannel $channel): bool
    {
        return DB::transaction(function () use ($context, $channel): bool {
            $log = $this->logs->claim($context, $channel);

            if ($log === null) {
                return false;
            }

            SendNotificationOnChannelJob::dispatch($context, $channel, (int) $log->getKey());

            return true;
        });
    }
}
