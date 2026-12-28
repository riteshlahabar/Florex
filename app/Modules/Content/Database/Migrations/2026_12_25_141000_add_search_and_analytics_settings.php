<?php

declare(strict_types=1);

use Florex\Content\Support\GoogleAnalytics;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The picture shown when a page is shared, and Google Analytics. Added only
 * where missing; the measurement ID starts empty, so analytics starts off.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        foreach ($this->rows() as [$key, $value, $type]) {
            if (DB::table('settings')->where('key', $key)->doesntExist()) {
                DB::table('settings')->insert([
                    'key' => $key, 'value' => $value, 'group' => strstr($key, '.', true), 'type' => $type,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->rows(), 0))->delete();

        Cache::forget('settings.all');
    }

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string}>
     */
    private function rows(): array
    {
        $rows = [
            ['seo.share_image', null, 'image'],
            [GoogleAnalytics::ID_SETTING, null, 'string'],
        ];

        foreach (GoogleAnalytics::DEFAULTS as $name => $text) {
            $rows[] = ['analytics.'.$name, $text, 'string'];
        }

        return $rows;
    }
};
