<?php

use Florex\Delivery\Repositories\SlotRepository;
use Florex\Delivery\Support\SlotTimes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data fix: seeded slots read "9:00 AM - 12:00 PM" while slots the admin adds
 * read "9 AM - 12 PM". Every slot's label is rebuilt from its times by the
 * same builder SaveSlotAction uses. The times do not change, so orders on a
 * slot still mean the same window. One-way.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('delivery_slots')->orderBy('id')->each(function (object $slot): void {
            DB::table('delivery_slots')->where('id', $slot->id)->update([
                'label' => SlotTimes::label((string) $slot->start_time, (string) $slot->end_time),
            ]);
        });

        app(SlotRepository::class)->forget();
    }

    public function down(): void
    {
        // The old labels are not restored.
    }
};
