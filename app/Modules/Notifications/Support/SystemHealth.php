<?php

declare(strict_types=1);

namespace Florex\Notifications\Support;

use App\Support\Backup\BackupFolder;
use App\Support\Backup\BackupKind;
use App\Support\Dates;
use Florex\Notifications\Data\HealthFinding;
use Florex\Payments\Actions\ListStuckRefundsAction;
use Florex\Payments\Models\Refund;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;

/**
 * Looks at the scheduler, the queue worker, the backups and the refunds. Only
 * looks: CheckSystemHealthAction tells staff.
 */
class SystemHealth
{
    public function __construct(
        private readonly Heartbeats $heartbeats,
        private readonly BackupFolder $backups,
        private readonly ListStuckRefundsAction $stuckRefunds,
        private readonly Config $config,
    ) {}

    /**
     * @return array<int, HealthFinding>
     */
    public function findings(): array
    {
        return [
            ...$this->processes(),
            ...array_map($this->backup(...), BackupKind::cases()),
            // Needs the database; the others must be looked at without it too.
            ...rescue(fn (): array => $this->refunds(), []),
        ];
    }

    /**
     * Confirmed by a second check: right after maintenance mode or a restart
     * both are silent for a moment.
     *
     * @return array<int, HealthFinding>
     */
    private function processes(): array
    {
        $scheduler = $this->heartbeats->lastSeen(Heartbeats::SCHEDULER);
        $worker = $this->heartbeats->lastSeen(Heartbeats::WORKER);
        $alertScheduler = $this->heartbeats->isSilent(Heartbeats::SCHEDULER) ? SystemAlerts::schedulerStopped($scheduler) : null;
        $alertWorker = $this->needsWorker() && $this->heartbeats->isSilent(Heartbeats::WORKER) ? SystemAlerts::workerStopped($worker) : null;

        return [
            new HealthFinding('scheduler', 'Scheduler', $this->seen($scheduler), $alertScheduler, confirm: true),
            new HealthFinding('worker', 'Queue worker', $this->needsWorker() ? $this->seen($worker) : 'not used', $alertWorker, confirm: true),
        ];
    }

    private function backup(BackupKind $kind): HealthFinding
    {
        $newest = array_values($this->backups->all($kind))[0] ?? null;
        $oldest = Carbon::now()->subHours((int) $this->config->get('backup.alert_after_hours'));

        return new HealthFinding(
            'backup.'.$kind->value,
            'Backup: '.strtolower($kind->label()),
            'newest '.(Dates::dateTime($newest) ?? 'none'),
            $newest === null || $newest->lt($oldest) ? SystemAlerts::backupMissing($kind, $newest) : null,
        );
    }

    /**
     * @return array<int, HealthFinding>
     */
    private function refunds(): array
    {
        $findings = $this->stuckRefunds->handle()->map(fn (Refund $refund): HealthFinding => new HealthFinding(
            'refund.'.$refund->id,
            'Refund',
            'order '.$refund->payment->order->order_number.' is not sent',
            SystemAlerts::refundNotSent($refund),
        ))->all();

        return $findings === [] ? [new HealthFinding('refunds', 'Refunds', 'none waiting')] : $findings;
    }

    private function needsWorker(): bool
    {
        return $this->config->get('queue.default') !== 'sync';
    }

    private function seen(?Carbon $time): string
    {
        return $time === null ? 'never seen' : 'last seen '.Dates::dateTime($time);
    }
}
