<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What a coupon covers (all products, some products or some categories), who
 * may use it, whether it also takes money off products already below their MRP,
 * and Draft. The defaults leave every existing coupon exactly as it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('applies_to', 10)->default('all')->after('min_order_paise');
            // {"product_ids": [...]} or {"category_ids": [...]}, as offers keep theirs.
            $table->json('scope_config')->nullable()->after('applies_to');
            // individual or business; null is every customer.
            $table->string('customer_type', 20)->nullable()->after('scope_config');
            $table->boolean('combines_with_offers')->default(true)->after('customer_type');
            $table->boolean('is_draft')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        // A draft has never been usable; without the column it must stay so.
        DB::table('coupons')->where('is_draft', true)->update(['is_active' => false]);

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['applies_to', 'scope_config', 'customer_type', 'combines_with_offers', 'is_draft']);
        });
    }
};
