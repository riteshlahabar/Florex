<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promotional opt-ins, one row per customer.
 *
 * Its own table rather than columns on `users`: `users` belongs to the Customers
 * module, and marketing consent is this module's concern. A customer with no row
 * is opted in - the defaults below are the same defaults the API reports.
 *
 * Only promotional channels appear here. Transactional notifications concern
 * money the customer has already paid and are deliberately not optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('promotional_push')->default(true);
            $table->boolean('promotional_email')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
