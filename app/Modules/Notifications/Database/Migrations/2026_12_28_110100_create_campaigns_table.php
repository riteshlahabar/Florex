<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A message staff send to the customers who asked for offers. Who it went to is
 * in notification_logs, where the unique key already stops a second send.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->text('message');
            $table->json('channels');
            $table->string('status', 16)->default('draft')->index();
            $table->foreignId('sent_by')->nullable()->constrained('admin_users')->restrictOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->foreignId('campaign_id')->nullable()->after('order_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('campaign_id');
        });

        Schema::dropIfExists('campaigns');
    }
};
