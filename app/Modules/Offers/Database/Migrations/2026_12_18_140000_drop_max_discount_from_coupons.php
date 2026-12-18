<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coupons no longer carry a maximum-discount cap (owner, 18-12-2026): a coupon
 * is a percent discount or a fixed amount discount and nothing else. down()
 * brings the column back empty - the old caps are not restored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('max_discount_paise');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedBigInteger('max_discount_paise')->nullable()->after('min_order_paise');
        });
    }
};
