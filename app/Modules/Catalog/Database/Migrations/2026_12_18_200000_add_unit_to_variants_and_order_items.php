<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What one unit of a variant is (`Florex\Catalog\Enums\VariantUnit`): its
 * price and stock count one of these, shown as "₹500 / bundle".
 *
 * `order_items.unit` is the copy taken when the order is placed, so changing a
 * variant's unit later never rewrites an old order. Existing rows on both
 * tables become `piece`, which is what every price meant until now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('unit', 20)->default('piece')->after('name');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('unit', 20)->default('piece')->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('unit');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
    }
};
