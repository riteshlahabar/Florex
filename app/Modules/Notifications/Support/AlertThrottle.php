<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use Florex\Notifications\Data\SystemAlert;
use Illuminate\Support\Carbon;

/**
 * Decides whether an alert is emailed now or only counted. One email for each
 * group in its quiet time, at most MAX_PER_HOUR about errors altogether, and
 * none for a while after one could not be sent.
 */
class AlertThrottle
{
    public const MAX_PER_HOUR = 10;

    private const PAUSE_SECONDS = 900;

    private const REMEMBER_SECONDS = 604800;

    public function __construct(private readonly MonitoringStore $store) {}

    /**
     * Null when the alert must wait; otherwise how many of its group were
     * counted since the last email.
     */
    public function claim(SystemAlert $alert): ?int
    {
        // The test email, asked for by a person who is waiting for it.
        if ($alert->quietMinutes === 0) {
            return 0;
        }

        $state = $this->state($alert);
        $now = Carbon::now()->getTimestamp();

        $quiet = $state['sent_at'] !== null && $now - $state['sent_at'] < $alert->quietMinutes * 60;

        if ($quiet || $this->isPaused() || ($alert->limited && $this->sentThisHour() >= self::MAX_PER_HOUR)) {
            $this->remember($alert, ['sent_at' => $state['sent_at'], 'held' => $state['held'] + 1]);

            return null;
        }

        $this->remember($alert, ['sent_at' => $now, 'held' => 0]);

        if ($alert->limited) {
            $this->store->put($this->hourKey(), $this->sentThisHour() + 1, 7200);
        }

        return $state['held'];
    }

    /**
     * True once the email being sent is the last one about errors this hour.
     */
    public function limitReached(): bool
    {
        return $this->sentThisHour() >= self::MAX_PER_HOUR;
    }

    /**
     * The email did not leave. The group is open again, and every alert waits a
     * little, so a broken mailbox does not slow down each request that fails.
     */
    public function failed(SystemAlert $alert, int $held): void
    {
        $this->remember($alert, ['sent_at' => null, 'held' => $held + 1]);
        $this->store->put('paused', true, self::PAUSE_SECONDS);
    }

    private function isPaused(): bool
    {
        return $this->store->get('paused') === true;
    }

    private function sentThisHour(): int
    {
        return (int) $this->store->get($this->hourKey());
    }

    private function hourKey(): string
    {
        return 'sent.'.Carbon::now()->format('YmdH');
    }

    /**
     * @return array{sent_at: int|null, held: int}
     */
    private function state(SystemAlert $alert): array
    {
        $state = $this->store->get('alert.'.$alert->group);

        return is_array($state) ? $state : ['sent_at' => null, 'held' => 0];
    }

    /**
     * @param  array{sent_at: int|null, held: int}  $state
     */
    private function remember(SystemAlert $alert, array $state): void
    {
        $this->store->put('alert.'.$alert->group, $state, self::REMEMBER_SECONDS);
    }
}
