<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The coupon banner of the Offers page, which the page could already show but
 * nobody could fill in. Added only where missing; no code means no banner.
 */
return new class extends Migration
{
    private const array ROWS = [
        'offers.banner_coupon_code' => null,
        'offers.banner_title' => 'A little extra joy with FLOREX',
        'offers.banner_text' => 'Apply the code at checkout to see your discount.',
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::ROWS as $key => $value) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => 'offers', 'type' => 'string',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_keys(self::ROWS))->delete();

        Cache::forget('settings.all');
    }
};
