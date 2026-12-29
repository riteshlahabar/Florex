<?php

/*
 * Emails to staff about errors, failed jobs, backups, the scheduler and the
 * queue worker. See docs/07-operations/monitoring.md
 */
$served = ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true);

return [

    // Off on a developer's PC, so nobody is emailed about work in progress.
    'enabled' => (bool) env('MONITORING_ENABLED', $served),

    // Kept in files, not in the database: the database may be what is broken.
    'cache_store' => 'file',

    // Silent for this long means stopped. A cron may run only every 5 minutes.
    'silent_after_minutes' => 15,

];
