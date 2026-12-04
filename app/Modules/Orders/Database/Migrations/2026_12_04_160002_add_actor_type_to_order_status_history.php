<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admins live in `admin_users`, not `users` - customers are phone-keyed with no
 * password (D4), so staff accounts cannot share that table.
 *
 * That makes `changed_by` ambiguous: the same integer means a customer on a
 * self-cancellation and a member of staff on a confirmation. The foreign key to
 * `users` has to go, because an admin id is not a user id - and an unconstrained
 * id with no type would read back as the wrong person rather than as an error.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->dropForeign(['changed_by']);
        });

        Schema::table('order_status_history', function (Blueprint $table) {
            $table->string('changed_by_type', 16)->nullable()->after('changed_by');
        });

        // Everything already recorded was written before admins existed, so
        // every non-null actor so far is a customer.
        DB::table('order_status_history')
            ->whereNotNull('changed_by')
            ->update(['changed_by_type' => 'customer']);
    }

    public function down(): void
    {
        Schema::table('order_status_history', function (Blueprint $table) {
            $table->dropColumn('changed_by_type');
        });

        Schema::table('order_status_history', function (Blueprint $table) {
            $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();
        });
    }
};
