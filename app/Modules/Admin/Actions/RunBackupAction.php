<?php

declare(strict_types=1);

namespace Florex\Admin\Actions;

use App\Support\Backup\BackupException;
use App\Support\Backup\BackupFolder;
use App\Support\Backup\BackupKind;
use App\Support\Backup\BackupRetention;
use App\Support\Backup\DatabaseBackupCheck;
use App\Support\Backup\FilesBackupCheck;
use App\Support\Backup\MySqlDump;
use App\Support\Backup\UploadsArchive;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Facades\DB;

/**
 * Makes one backup, reads it back, and only then keeps it and deletes the old
 * ones. A backup that fails deletes nothing but itself.
 */
class RunBackupAction
{
    public function __construct(
        private readonly BackupFolder $folder,
        private readonly MySqlDump $dump,
        private readonly UploadsArchive $uploads,
        private readonly DatabaseBackupCheck $checkDatabase,
        private readonly FilesBackupCheck $checkFiles,
        private readonly Config $config,
    ) {}

    /**
     * @return string the file and what is in it
     *
     * @throws BackupException
     */
    public function handle(BackupKind $kind): string
    {
        $this->folder->prepare();
        $partial = $this->folder->partial($kind);

        try {
            $contents = match ($kind) {
                BackupKind::Database => $this->database($partial),
                BackupKind::Files => $this->checkFiles->handle($partial, $this->uploads->write($partial)),
            };
            $name = $this->folder->publish($partial);
        } finally {
            if (is_file($partial)) {
                @unlink($partial);
            }
        }

        $this->deleteOld($kind);

        return "{$name} ({$contents})";
    }

    private function database(string $partial): string
    {
        $connection = DB::connection();

        $this->dump->write($connection, $partial);

        return $this->checkDatabase->handle($partial, array_column(
            $connection->getSchemaBuilder()->getTables($connection->getDatabaseName()),
            'name',
        ));
    }

    private function deleteOld(BackupKind $kind): void
    {
        $keep = $this->config->get('backup.keep.'.$kind->value);

        foreach (BackupRetention::expired($this->folder->all($kind), $keep['days'], $keep['weeks']) as $name) {
            $this->folder->delete($name);
        }
    }
}
