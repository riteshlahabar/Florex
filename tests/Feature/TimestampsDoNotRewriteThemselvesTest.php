<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * MariaDB adds ON UPDATE current_timestamp() to a bare NOT NULL timestamp, so
 * the column moves to "now" whenever its row is saved. The suite runs on SQLite,
 * which never does this, so the migration definitions are checked instead.
 */
class TimestampsDoNotRewriteThemselvesTest extends TestCase
{
    /** Already released, and corrected by 2026_12_17_210000. */
    private const CORRECTED = [
        '2026_12_04_101003_create_scheduled_notifications_table.php: send_at',
        '2026_12_08_100203_create_email_otps_table.php: expires_at',
    ];

    public function test_every_required_timestamp_states_its_default(): void
    {
        $files = [
            ...File::glob(database_path('migrations/*.php')),
            ...File::glob(app_path('Modules/*/Database/Migrations/*.php')),
        ];
        $bare = [];

        foreach ($files as $file) {
            // The correcting migration has to name the bare form to undo itself.
            if (str_contains($file, '2026_12_17_210000')) {
                continue;
            }

            preg_match_all('/->timestamp(?:Tz)?\(\s*[\'"](\w+)[\'"][^;]*;/', File::get($file), $columns, PREG_SET_ORDER);

            foreach ($columns as [$definition, $column]) {
                if (preg_match('/->(nullable\((?!\s*false)|useCurrent\(|default\()/', $definition) !== 1) {
                    $bare[] = basename($file).': '.$column;
                }
            }
        }

        sort($bare);

        $this->assertSame(self::CORRECTED, $bare, 'Add ->nullable() or ->useCurrent(), or MariaDB will rewrite the column on every save.');
    }
}
