<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * {{ full_address }} is now the whole standard address, PIN included, so a
 * template that adds the PIN after it would print the PIN twice. Only that
 * phrase changes; every other word an admin wrote is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->replace('{{ full_address }}, {{ pincode }}', '{{ full_address }}');
    }

    public function down(): void
    {
        // Only the seeded delivery reminder had the phrase.
        $this->replace('at {{ full_address }}. Please make sure', 'at {{ full_address }}, {{ pincode }}. Please make sure');
    }

    private function replace(string $from, string $to): void
    {
        foreach (DB::table('notification_templates')->get(['id', 'body']) as $template) {
            if (str_contains((string) $template->body, $from)) {
                DB::table('notification_templates')->where('id', $template->id)
                    ->update(['body' => str_replace($from, $to, $template->body)]);
            }
        }
    }
};
