<?php

declare(strict_types=1);

namespace App\Support\Backup;

use Carbon\CarbonImmutable;

/**
 * Which backups may be deleted. Counts days and weeks that have a backup, not
 * days on the calendar, so a month without backups never empties the folder.
 */
final class BackupRetention
{
    /**
     * @param  array<string, CarbonImmutable>  $backups  file name => when it was made
     * @return array<int, string> the names to delete
     */
    public static function expired(array $backups, int $days, int $weeks): array
    {
        arsort($backups);

        $newestOfDay = [];
        $newestOfWeek = [];

        foreach ($backups as $name => $madeAt) {
            $newestOfDay[$madeAt->format('Y-m-d')] ??= $name;
            $newestOfWeek[$madeAt->format('o-W')] ??= $name;
        }

        $keep = array_merge(
            array_slice(array_values($newestOfDay), 0, max(1, $days)),
            array_slice(array_values($newestOfWeek), 0, max(0, $weeks)),
        );

        return array_values(array_diff(array_keys($backups), $keep));
    }
}
