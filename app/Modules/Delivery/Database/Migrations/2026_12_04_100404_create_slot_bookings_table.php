<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rule 4: the capacity counter. One row per date and slot, locked with
 * lockForUpdate() inside the order transaction. Capacity is never derived by
 * counting orders - that races, and two checkouts would both take the last place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slot_bookings', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('delivery_slot_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('booked_count')->default(0);
            $table->timestamps();

            $table->unique(['date', 'delivery_slot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_bookings');
    }
};
