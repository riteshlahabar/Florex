<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The rest of FLOREX's own address, in the standard format. Added blank for the
 * owner to fill in, and only where missing; contact.address is not touched.
 */
return new class extends Migration
{
    private const KEYS = [
        'contact.area', 'contact.city', 'contact.landmark',
        'contact.district', 'contact.state', 'contact.pincode',
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::KEYS as $key) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => null, 'group' => 'contact', 'type' => 'string',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', self::KEYS)->delete();
    }
};
