<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A slot can run on a date range only (e.g. a Valentine's week slot). Both
 * ends are nullable: no range means every day, which is how every slot
 * already stored keeps working.
 *
 * `sort_order` is no longer typed by an admin; slots are shown by start
 * time, so existing rows get their start time in minutes, as new ones do.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_slots', function (Blueprint $table) {
            $table->date('available_from')->nullable()->after('end_time');
            $table->date('available_until')->nullable()->after('available_from');
        });

        foreach (DB::table('delivery_slots')->get(['id', 'start_time']) as $slot) {
            [$hours, $minutes] = array_map('intval', explode(':', (string) $slot->start_time));

            DB::table('delivery_slots')->where('id', $slot->id)->update(['sort_order' => $hours * 60 + $minutes]);
        }
    }

    public function down(): void
    {
        Schema::table('delivery_slots', function (Blueprint $table) {
            $table->dropColumn(['available_from', 'available_until']);
        });
    }
};
