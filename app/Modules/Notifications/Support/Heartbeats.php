<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;

/**
 * When the scheduler and the queue worker last showed they are running.
 */
class Heartbeats
{
    public const SCHEDULER = 'scheduler';

    public const WORKER = 'worker';

    private const REMEMBER_SECONDS = 31536000;

    public function __construct(
        private readonly MonitoringStore $store,
        private readonly Config $config,
    ) {}

    public function beat(string $process): void
    {
        $this->store->put('beat.'.$process, Carbon::now()->getTimestamp(), self::REMEMBER_SECONDS);
    }

    public function lastSeen(string $process): ?Carbon
    {
        $time = $this->store->get('beat.'.$process);

        return is_int($time) ? Carbon::createFromTimestamp($time, Carbon::now()->getTimezone()) : null;
    }

    /**
     * Silent for too long, or never seen at all.
     */
    public function isSilent(string $process): bool
    {
        return $this->lastSeen($process)
            ?->lt(Carbon::now()->subMinutes((int) $this->config->get('monitoring.silent_after_minutes'))) ?? true;
    }
}
