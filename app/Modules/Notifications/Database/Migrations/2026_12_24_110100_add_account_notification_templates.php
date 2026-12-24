<?php

use Florex\Notifications\Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the messages about a customer's account to a shop that is already set
 * up. A fresh install gets them from the seeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('notification_templates')->exists()) {
            (new NotificationTemplateSeeder)->addMissing();
        }
    }

    public function down(): void
    {
        DB::table('notification_templates')
            ->where('event', 'like', 'account.%')
            ->orWhere('event', 'admin.customer.pending')
            ->delete();
    }
};
