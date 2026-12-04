<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Order numbers are allocated from this single locked row inside the placement
 * transaction. An auto-increment id would burn a value on every rolled-back
 * attempt and leave gaps in the customer-visible FX series; a counter row rolls
 * back with the transaction that failed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_number_sequence', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('next_value')->default(10001);
        });

        DB::table('order_number_sequence')->insert(['next_value' => 10001]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_number_sequence');
    }
};
