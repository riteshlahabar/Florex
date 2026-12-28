<?php

declare(strict_types=1);

namespace Florex\Admin\Console;

use App\Support\Backup\BackupException;
use App\Support\Backup\BackupFolder;
use App\Support\Backup\BackupKind;
use App\Support\Backup\DatabaseBackupCheck;
use App\Support\Backup\FilesBackupCheck;
use App\Support\Dates;
use Illuminate\Console\Command;

/**
 * Lists the backups and reads the newest of each kind, or every one, from start
 * to end. Uses no database, so it works when the database is what was lost.
 */
class CheckBackupCommand extends Command
{
    protected $signature = 'florex:backup:check {--all : Read every backup, not only the newest of each kind}';

    protected $description = 'List the backups and check that they can be read';

    public function handle(BackupFolder $folder, DatabaseBackupCheck $checkDatabase, FilesBackupCheck $checkFiles): int
    {
        $this->line('Folder: '.$folder->path());
        $rows = [];
        $good = true;

        foreach (BackupKind::cases() as $kind) {
            $backups = $folder->all($kind);

            if ($backups === []) {
                $good = false;
                $rows[] = [$kind->label(), '-', '-', '-', 'NO BACKUP'];
            }

            foreach ($backups as $name => $madeAt) {
                $result = 'not read';

                if ($this->option('all') || $name === array_key_first($backups)) {
                    try {
                        $check = $kind === BackupKind::Database ? $checkDatabase : $checkFiles;
                        $result = 'good, '.$check->handle($folder->pathTo($name));
                    } catch (BackupException $e) {
                        $good = false;
                        $result = 'BAD: '.$e->getMessage();
                    }
                }

                $rows[] = [$kind->label(), Dates::dateTime($madeAt), $name, $this->megabytes($folder->pathTo($name)), $result];
            }
        }

        $this->table(['Backup', 'Made at', 'File', 'Size', 'Result'], $rows);

        return $good ? self::SUCCESS : self::FAILURE;
    }

    private function megabytes(string $path): string
    {
        return number_format((int) @filesize($path) / 1048576, 1).' MB';
    }
}
