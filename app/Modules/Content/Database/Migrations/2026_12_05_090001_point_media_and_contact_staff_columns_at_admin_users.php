<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The last two staff-actor columns still keyed to `users`.
 *
 * Media is uploaded by staff and an enquiry is handled by staff - never by a
 * customer - so both belong to `admin_users`. Left on `users`, admin #3
 * uploading an image would read back as customer #3 having done it: the same
 * silent misattribution the order and review columns were repointed for.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const COLUMNS = ['media' => 'uploaded_by', 'contact_submissions' => 'handled_by'];

    public function up(): void
    {
        $this->repoint('admin_users');
    }

    public function down(): void
    {
        $this->repoint('users');
    }

    private function repoint(string $table): void
    {
        foreach (self::COLUMNS as $on => $column) {
            Schema::table($on, function (Blueprint $blueprint) use ($column): void {
                $blueprint->dropForeign([$column]);
            });

            // An id that has no row in the new target (a customer id written
            // before this fix) would make the new key fail on an existing
            // database. It was a wrong attribution anyway, so it becomes null.
            DB::table($on)->whereNotNull($column)
                ->whereNotIn($column, DB::table($table)->select('id'))
                ->update([$column => null]);

            Schema::table($on, function (Blueprint $blueprint) use ($column, $table): void {
                $blueprint->foreign($column)->references('id')->on($table)->nullOnDelete();
            });
        }
    }
};
