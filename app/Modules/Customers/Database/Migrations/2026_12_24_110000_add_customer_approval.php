<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff approve a customer before they see prices and buy. Everyone already on
 * the shop stays able to order, so they start approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('approval_status', 20)->default('pending')->index()->after('is_active');
            $table->string('approval_note', 500)->nullable()->after('approval_status');
        });

        DB::table('users')->update(['approval_status' => 'approved']);

        Schema::create('customer_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Null when the customer changed it themselves, by answering a request.
            $table->foreignId('admin_user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('from_status', 20);
            $table->string('to_status', 20);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_approvals');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['approval_status']);
            $table->dropColumn(['approval_status', 'approval_note']);
        });
    }
};
