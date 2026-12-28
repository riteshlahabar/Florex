<?php

/*
 * Backups of the database and the uploaded images (florex:backup:run).
 * Restore steps: docs/07-operations/backup-restore.md
 */
$served = ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

return [

    // Takes the nightly backup. Off on a developer's PC; the command still works there.
    'scheduled' => $served,

    // The time of day (IST) of the nightly backup.
    'daily_at' => '02:30',

    // An absolute folder outside every website folder, e.g. /home/<user>/florex-backups.
    'path' => env('BACKUP_PATH') ?: storage_path('app/backups'),

    // The full path when the server does not find it by name.
    'mysqldump' => env('MYSQLDUMP_PATH') ?: 'mysqldump',

    // How many are kept: the newest of each of the last days and weeks that have one.
    'keep' => [
        'database' => ['days' => 14, 'weeks' => 8],
        'files' => ['days' => 3, 'weeks' => 4],
    ],

    // Staff are told when the newest good backup is older than this.
    'alert_after_hours' => 26,

];
