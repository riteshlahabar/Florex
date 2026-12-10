<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wider delivery areas beside the single PIN codes of service_pincodes: a whole
 * city (India Post district), a whole state, or all of India. Several may be
 * active at once; CheckServiceabilityAction picks the most specific match.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_areas', function (Blueprint $table) {
            $table->id();
            // Florex\Delivery\Enums\ServiceAreaType: city, state, country.
            $table->string('type', 20);
            // Null for country; set for state and city.
            $table->string('state', 80)->nullable();
            // Set for city only.
            $table->string('district', 80)->nullable();
            // Null falls back to the delivery.default_charge_paise setting.
            $table->unsignedBigInteger('delivery_charge_paise')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['type', 'state', 'district']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_areas');
    }
};
