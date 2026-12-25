<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every time an order was given to, or taken from, a delivery person. Kept apart
 * from `order_status_history`, which the customer reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Null from: the first assignment. Null to: taken back, nobody yet.
            $table->foreignId('from_staff_id')->nullable()->constrained('delivery_staff')->restrictOnDelete();
            $table->foreignId('to_staff_id')->nullable()->constrained('delivery_staff')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_assignments');
    }
};
