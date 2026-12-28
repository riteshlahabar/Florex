<?php

declare(strict_types=1);

namespace App\Support\Backup;

enum BackupKind: string
{
    case Database = 'database';
    case Files = 'files';

    public function extension(): string
    {
        return match ($this) {
            self::Database => 'sql.gz',
            self::Files => 'zip',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Database',
            self::Files => 'Uploaded images',
        };
    }
}
