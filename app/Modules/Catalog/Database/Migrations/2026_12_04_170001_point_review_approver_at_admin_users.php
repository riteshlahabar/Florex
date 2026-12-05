<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A review is approved by a member of staff, never by a customer, so
 * `approved_by` belongs to `admin_users`.
 *
 * Under the old `users` key it would either have rejected every moderation or
 * silently matched the customer who happens to share that id - recording the
 * reviewer's neighbour as the person who approved their review.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('admin_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });
    }
};
