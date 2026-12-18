<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * MariaDB (and MySQL with explicit_defaults_for_timestamp off) silently adds
 * `DEFAULT current_timestamp() ON UPDATE current_timestamp()` to a table's
 * first NOT NULL timestamp. So every save of the row moved the time to "now":
 * one wrong sign-in code expired the correct one, and marking a reminder sent
 * or cancelled rewrote when it was due.
 *
 * An explicit default is what stops the server adding its own. It also fails
 * safe, since a code saved without an expiry is already expired. Stored values
 * are untouched. SQLite never had the problem.
 */
return new class extends Migration
{
    /** @var array<string, string> table => column */
    private const COLUMNS = [
        'email_otps' => 'expires_at',
        'scheduled_notifications' => 'send_at',
    ];

    public function up(): void
    {
        $this->change(fn (Blueprint $table, string $column) => $table->timestamp($column)->useCurrent()->change());
    }

    /** Back to the definition the create migrations asked for. */
    public function down(): void
    {
        $this->change(fn (Blueprint $table, string $column) => $table->timestamp($column)->change());
    }

    private function change(callable $definition): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, fn (Blueprint $table) => $definition($table, $column));
        }
    }
};
