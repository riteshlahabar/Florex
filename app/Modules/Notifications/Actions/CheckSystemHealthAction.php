<?php

declare(strict_types=1);

namespace Florex\Notifications\Actions;

use Florex\Notifications\Data\HealthFinding;
use Florex\Notifications\Support\MonitoringStore;
use Florex\Notifications\Support\SystemHealth;
use Illuminate\Support\Carbon;

/**
 * Runs the health check and tells staff what is wrong. Run by the scheduler,
 * and by the website itself when the scheduler is silent (WatchSchedulerAction).
 */
class CheckSystemHealthAction
{
    /** Two checks closer together than this count as one. */
    private const CONFIRM_SECONDS = 240;

    public function __construct(
        private readonly SystemHealth $health,
        private readonly SendSystemAlertAction $send,
        private readonly MonitoringStore $store,
    ) {}

    /**
     * @return array<int, HealthFinding>
     */
    public function handle(): array
    {
        $findings = $this->health->findings();

        foreach ($findings as $finding) {
            if ($finding->isGood()) {
                $this->store->forget('suspect.'.$finding->key);
            } elseif (! $finding->confirm || $this->isConfirmed($finding)) {
                $this->send->handle($finding->alert);
            }
        }

        return $findings;
    }

    private function isConfirmed(HealthFinding $finding): bool
    {
        $since = $this->store->get('suspect.'.$finding->key);

        if (! is_int($since)) {
            $this->store->put('suspect.'.$finding->key, Carbon::now()->getTimestamp(), 86400);

            return false;
        }

        return Carbon::now()->getTimestamp() - $since >= self::CONFIRM_SECONDS;
    }
}
