<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The people who deliver FLOREX orders. Records only: they have no login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_staff', function (Blueprint $table): void {
            $table->id();
            $table->string('employee_code', 30)->unique();
            $table->string('name', 120);
            $table->string('phone', 10);
            $table->string('vehicle_details', 120)->nullable();
            $table->string('assigned_area', 120)->nullable();
            // On duty now; `is_active` is whether they still work here.
            $table->boolean('is_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_staff');
    }
};
