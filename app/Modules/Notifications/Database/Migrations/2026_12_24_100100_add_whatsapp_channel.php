<?php

use Florex\Notifications\Database\Seeders\WhatsAppSettingsSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Turns WhatsApp on for a shop that is already set up: the settings rows its
 * screen edits, and one WhatsApp message for every text message template, with
 * the same words. A fresh install gets both from the seeders instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->exists()) {
            (new WhatsAppSettingsSeeder)->run();
        }

        $existing = DB::table('notification_templates')->where('channel', 'whatsapp')->pluck('event')->all();

        DB::table('notification_templates')
            ->where('channel', 'sms')
            ->whereNotIn('event', $existing)
            ->get()
            ->each(fn (object $template) => DB::table('notification_templates')->insert([
                'event' => $template->event,
                'channel' => 'whatsapp',
                'subject' => null,
                'body' => $template->body,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
    }

    public function down(): void
    {
        DB::table('notification_templates')->where('channel', 'whatsapp')->delete();
        DB::table('settings')->where('group', 'whatsapp')->delete();
    }
};
