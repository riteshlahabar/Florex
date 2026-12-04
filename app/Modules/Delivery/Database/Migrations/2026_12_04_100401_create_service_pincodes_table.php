<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rule 2: delivery is limited to the PIN codes listed here. An empty or fully
 * inactive list means nothing is deliverable - that is correct, not a bug.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_pincodes', function (Blueprint $table) {
            $table->id();
            $table->string('pincode', 6)->unique();
            $table->string('area_name');
            // Null falls back to the delivery.default_charge_paise setting.
            $table->unsignedBigInteger('delivery_charge_paise')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_pincodes');
    }
};
