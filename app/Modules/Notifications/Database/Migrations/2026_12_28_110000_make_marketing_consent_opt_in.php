<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing needs the customer's own yes (D-23a). Until now a customer with no
 * choice saved counted as willing, and saving one switch stored the other one
 * as on, so no stored "on" proves that anybody asked for it. They all start off.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->defaultTo(false);

        DB::table('notification_preferences')->update(['promotional_push' => false, 'promotional_email' => false]);
    }

    public function down(): void
    {
        // The choices themselves are not put back: they were never consent.
        $this->defaultTo(true);
    }

    private function defaultTo(bool $default): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) use ($default): void {
            $table->boolean('promotional_push')->default($default)->change();
            $table->boolean('promotional_email')->default($default)->change();
        });
    }
};
