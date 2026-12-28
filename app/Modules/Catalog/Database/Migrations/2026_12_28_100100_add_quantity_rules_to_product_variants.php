<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The smallest quantity a variant sells in, the step it goes up by, and how
 * many stems one unit holds. 1 and 1 is what every variant did until now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->unsignedSmallInteger('min_quantity')->default(1)->after('unit');
            $table->unsignedSmallInteger('quantity_step')->default(1)->after('min_quantity');
            $table->unsignedSmallInteger('stems_per_pack')->nullable()->after('quantity_step');
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['min_quantity', 'quantity_step', 'stems_per_pack']);
        });
    }
};
