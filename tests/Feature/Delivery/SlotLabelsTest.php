<?php

declare(strict_types=1);

namespace Tests\Feature\Delivery;

use Florex\Delivery\Database\Seeders\DeliverySeeder;
use Florex\Delivery\Models\DeliverySlot;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Seeded slots and slots the admin adds read alike ("9 AM - 12 PM"), and the
 * data fix relabels slots saved before that from their times.
 */
class SlotLabelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_slots_use_the_same_label_builder_and_reseeding_adds_none(): void
    {
        $this->seed(DeliverySeeder::class);
        $this->seed(DeliverySeeder::class);

        $this->assertSame(
            ['9 AM - 12 PM', '12 PM - 3 PM', '3 PM - 6 PM'],
            DeliverySlot::query()->orderBy('sort_order')->pluck('label')->all(),
        );
    }

    public function test_the_data_fix_relabels_existing_slots_from_their_times(): void
    {
        $old = DeliverySlot::factory()->create(['label' => '9:00 AM - 12:00 PM', 'start_time' => '09:00:00', 'end_time' => '12:00:00']);
        $half = DeliverySlot::factory()->create(['label' => 'Evening', 'start_time' => '16:30:00', 'end_time' => '19:00:00']);

        /** @var Migration $migration */
        $migration = require base_path('app/Modules/Delivery/Database/Migrations/2026_12_18_190100_relabel_delivery_slots_from_their_times.php');
        $migration->up();

        $this->assertSame('9 AM - 12 PM', $old->refresh()->label);
        $this->assertSame('4:30 PM - 7 PM', $half->refresh()->label);
    }
}
