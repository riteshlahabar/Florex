<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One slot closed on one date, while the rest of that day stays open.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_slot_closures', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('delivery_slot_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['date', 'delivery_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_slot_closures');
    }
};
