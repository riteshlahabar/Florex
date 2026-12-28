<?php

declare(strict_types=1);

use Florex\Catalog\Support\QuestionCopy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The words around product questions and the report form, as editable settings.
 * Added only where missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach (QuestionCopy::DEFAULTS as $name => $text) {
            $key = QuestionCopy::SETTING_PREFIX.$name;

            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $text, 'group' => 'questions', 'type' => 'string',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'questions')->delete();

        Cache::forget('settings.all');
    }
};
