<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The order cut-off time, the notice in hours and the delivery weekdays. Added
 * only where missing, and set so nothing changes: no cut-off, no extra notice,
 * deliveries on every day of the week.
 */
return new class extends Migration
{
    private const array ROWS = [
        ['delivery.order_cutoff_time', null, 'string'],
        ['delivery.min_notice_hours', '0', 'integer'],
        ['delivery.day_monday', '1', 'boolean'],
        ['delivery.day_tuesday', '1', 'boolean'],
        ['delivery.day_wednesday', '1', 'boolean'],
        ['delivery.day_thursday', '1', 'boolean'],
        ['delivery.day_friday', '1', 'boolean'],
        ['delivery.day_saturday', '1', 'boolean'],
        ['delivery.day_sunday', '1', 'boolean'],
    ];

    public function up(): void
    {
        $now = now();

        foreach (self::ROWS as [$key, $value, $type]) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => 'delivery', 'type' => $type,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column(self::ROWS, 0))->delete();

        Cache::forget('settings.all');
    }
};
