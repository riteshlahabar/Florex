<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Units held by orders that are placed but not yet confirmed (awaiting payment
 * or admin approval). Available to sell = stock - reserved_stock. Confirmation
 * turns a hold into a deduction; rejection, cancellation and expiry release it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedInteger('reserved_stock')->default(0)->after('stock');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('reserved_stock');
        });
    }
};
