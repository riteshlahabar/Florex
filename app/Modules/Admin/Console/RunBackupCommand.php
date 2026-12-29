<?php

declare(strict_types=1);

namespace Florex\Admin\Console;

use App\Support\Backup\BackupException;
use App\Support\Backup\BackupKind;
use Florex\Admin\Actions\RunBackupAction;
use Florex\Notifications\Actions\SendSystemAlertAction;
use Florex\Notifications\Support\SystemAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Backs up the database and the uploaded images. Runs every night from the
 * scheduler; run it by hand before a deploy. A failure is emailed to staff, and
 * one kind failing does not stop the other.
 */
class RunBackupCommand extends Command
{
    protected $signature = 'florex:backup:run';

    protected $description = 'Back up the database and the uploaded images, and check both backups';

    public function handle(RunBackupAction $backup, SendSystemAlertAction $alert): int
    {
        $failed = false;

        foreach (BackupKind::cases() as $kind) {
            try {
                $this->info($kind->label().': '.$backup->handle($kind));
            } catch (Throwable $e) {
                $failed = true;
                $reason = $e instanceof BackupException ? $e->getMessage() : 'An unexpected error: '.class_basename($e).'.';

                Log::error('Backup failed.', ['kind' => $kind->value, 'reason' => $reason, 'place' => basename($e->getFile()).':'.$e->getLine()]);
                $this->error($kind->label().': '.$reason);
                $alert->handle(SystemAlerts::backupFailed($kind, $reason));
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
