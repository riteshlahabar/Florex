<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The "Why-us badges" section type is gone (owner, 18-12-2026): its badges
 * were edited in one text box the admin could not follow. Its rows are
 * deleted; the app already skips a type it does not know. One-way.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('home_sections')->where('type', 'usp_badges')->delete();
        Cache::forget('content.home_sections.active');
    }

    public function down(): void
    {
        // The deleted sections are not restored.
    }
};
