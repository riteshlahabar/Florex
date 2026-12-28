<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A product's own booking rules: days it needs to prepare, and the dates it
 * can (or cannot) be delivered on. 0 and `any` add nothing to the shop's rules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedSmallInteger('lead_time_days')->default(0)->after('available_until');
            // any, only or except (Florex\Delivery\Enums\DateRule).
            $table->string('delivery_date_rule', 10)->default('any')->after('lead_time_days');
            // ["2027-02-14", ...]
            $table->json('delivery_dates')->nullable()->after('delivery_date_rule');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['lead_time_days', 'delivery_date_rule', 'delivery_dates']);
        });
    }
};
