<?php

use Florex\Content\Repositories\SettingsRepository;
use Florex\Content\Support\IntroCopy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The mobile app's introductory screens (decision D-26c), added only where
 * missing so a re-run never undoes the owner's own words.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (IntroCopy::rows() as [$key, $value, $group, $type]) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => $group, 'type' => $type->value,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        app(SettingsRepository::class)->forget();
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column(IntroCopy::rows(), 0))->delete();

        app(SettingsRepository::class)->forget();
    }
};
