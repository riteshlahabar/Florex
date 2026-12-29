<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Support\Heartbeats;
use Florex\Notifications\Support\MonitoringStore;
use Illuminate\Contracts\Foundation\Application;

/**
 * Notices from the website that the scheduler has stopped, because a stopped
 * scheduler cannot say so itself. Runs after a page was sent, and looks only
 * once in five minutes.
 */
class WatchSchedulerAction
{
    private const EVERY_SECONDS = 300;

    public function __construct(
        private readonly Application $app,
        private readonly Heartbeats $heartbeats,
        private readonly MonitoringStore $store,
        private readonly CheckSystemHealthAction $checkHealth,
    ) {}

    public function handle(): void
    {
        // In maintenance mode the scheduler and the worker rest on purpose.
        if ($this->app->isDownForMaintenance() || ! $this->store->add('watched', true, self::EVERY_SECONDS)) {
            return;
        }

        if ($this->heartbeats->isSilent(Heartbeats::SCHEDULER)) {
            $this->checkHealth->handle();

            return;
        }

        $this->store->forget('suspect.scheduler');
    }
}
