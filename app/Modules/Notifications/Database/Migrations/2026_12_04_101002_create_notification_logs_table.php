<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The unique idempotency_key - event plus recipient plus order - is what makes a
 * queue retry safe. Without it a retried job sends the customer a second SMS.
 * The log is also the audit trail for whether the customer was actually told.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 64);
            $table->string('channel', 16);
            $table->nullableMorphs('notifiable');
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 16);
            $table->string('provider_message_id')->nullable();
            $table->text('error')->nullable();
            $table->string('idempotency_key')->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['event', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
