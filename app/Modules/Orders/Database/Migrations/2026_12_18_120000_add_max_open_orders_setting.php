<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * orders.max_open_per_customer: how many unsettled orders (awaiting
 * confirmation, payment pending) one customer may hold. Added only where
 * missing, so a value an admin already set is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->where('key', 'orders.max_open_per_customer')->exists()) {
            return;
        }

        $now = now();

        DB::table('settings')->insert([
            'key' => 'orders.max_open_per_customer', 'value' => '3', 'group' => 'orders', 'type' => 'integer',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'orders.max_open_per_customer')->delete();
    }
};
