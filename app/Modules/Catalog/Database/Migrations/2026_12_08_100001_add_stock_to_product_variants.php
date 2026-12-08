<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock lives on the variant, beside the price, because that is the thing that
 * is actually bought and counted.
 *
 * It is an **indicative count, not a gate.** Business rule 5 means a paid order
 * is not a sale until an admin confirms it against what FLOREX can really get
 * from the market, so nothing in the system refuses an order because this
 * number is low. It exists to tell operations when to restock
 * (`admin.stock.low`) and to come down when a sale is accepted.
 *
 * Default 0 on existing rows: FLOREX has never recorded a count, and 0 says so
 * honestly. It cannot block anything, and a low-stock alert only fires on a
 * change that crosses the threshold downwards, so a shop full of zeroes alerts
 * nobody until somebody actually stocks a variant and sells it down.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->after('mrp_paise');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('stock');
        });
    }
};
