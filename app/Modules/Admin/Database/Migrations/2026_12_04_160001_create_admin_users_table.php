<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin accounts, separate from `users` on purpose.
 *
 * Customers are phone-keyed and have no password column at all (D4). An admin
 * signs in with an email and a password, so sharing that table would mean
 * reopening exactly what D4 closed - and would give every customer row a
 * password field nothing should ever write.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // Defaults to the narrowest role, so a row written without an
            // explicit one grants the least access rather than the most.
            $table->string('role', 32)->default('operations');
            // Disabling beats deleting: an admin who leaves must stop being
            // able to sign in, while the orders they confirmed keep pointing
            // at a real row.
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_users');
    }
};
