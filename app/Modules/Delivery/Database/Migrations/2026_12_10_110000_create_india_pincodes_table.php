<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every Indian PIN code with its district and state, from India Post's All
 * India Pincode Directory (data.gov.in, GODL-India). A lookup table only: it
 * says where a PIN is, never whether FLOREX delivers there - that is
 * service_pincodes and service_areas. Loaded by IndiaPincodesSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('india_pincodes', function (Blueprint $table) {
            $table->string('pincode', 6)->primary();
            $table->string('district', 80);
            $table->string('state', 80);

            $table->index(['state', 'district']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('india_pincodes');
    }
};
