<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `confirmed_by` and `rejected_by` are admin-only columns - rule 5 is a decision
 * made by FLOREX staff, never by a customer - so they point at `admin_users`.
 *
 * Left under the old `users` foreign key they would have rejected every real
 * confirmation, or silently matched an unrelated customer with the same id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['confirmed_by']);
            $table->dropForeign(['rejected_by']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('confirmed_by')->references('id')->on('admin_users')->nullOnDelete();
            $table->foreign('rejected_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['confirmed_by']);
            $table->dropForeign(['rejected_by']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('confirmed_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('rejected_by')->references('id')->on('users')->nullOnDelete();
        });
    }
};
