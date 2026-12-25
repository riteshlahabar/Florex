<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What came of each delivery attempt: the proof of a delivery, or why it
 * failed. One row per attempt, with the date, slot and person it was made with,
 * so rescheduling the order never rewrites an earlier attempt.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_staff_id')->nullable()->constrained('delivery_staff')->restrictOnDelete();
            $table->date('delivery_date');
            $table->foreignId('delivery_slot_id')->constrained()->restrictOnDelete();
            $table->string('outcome', 20);
            $table->string('failure_reason', 40)->nullable();
            $table->string('received_by', 120)->nullable();
            $table->string('remarks', 500)->nullable();
            // Nullable only so MariaDB does not rewrite it on save.
            $table->timestamp('attempted_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('admin_users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['order_id', 'outcome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_attempts');
    }
};
