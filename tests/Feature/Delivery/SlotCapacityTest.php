<?php

declare(strict_types=1);

namespace Tests\Feature\Delivery;

use Florex\Delivery\Actions\AvailableSlotsAction;
use Florex\Delivery\Actions\ReleaseSlotAction;
use Florex\Delivery\Actions\ReserveSlotAction;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Illuminate\Support\Facades\DB;
use Tests\Feature\DomainTestCase;

/**
 * Business rule 4: slots are admin-defined, have a capacity, and can sell out.
 * Capacity is held on a counter row that the order transaction locks - never
 * derived by counting orders, which would race.
 */
class SlotCapacityTest extends DomainTestCase
{
    public function test_reserving_creates_the_counter_row_and_takes_one_place(): void
    {
        $slot = $this->slot(capacity: 3);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        $booking = SlotBooking::query()->firstOrFail();

        $this->assertSame($slot->id, $booking->delivery_slot_id);
        $this->assertSame(1, $booking->booked_count);
        $this->assertSame($date->format('Y-m-d'), $booking->date->format('Y-m-d'));
    }

    public function test_reservations_accumulate_on_one_counter_row(): void
    {
        $slot = $this->slot(capacity: 5);
        $date = $this->bookableDate();

        for ($i = 0; $i < 3; $i++) {
            DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        }

        $this->assertSame(1, SlotBooking::query()->count());
        $this->assertSame(3, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_the_reservation_past_capacity_is_refused(): void
    {
        $slot = $this->slot(capacity: 2);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        $this->expectException(SlotUnavailableException::class);

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
    }

    public function test_a_refused_reservation_does_not_increment_the_counter(): void
    {
        $slot = $this->slot(capacity: 1);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        try {
            DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        } catch (SlotUnavailableException) {
            // expected
        }

        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_capacity_is_counted_per_date_not_across_dates(): void
    {
        $slot = $this->slot(capacity: 1);

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($this->bookableDate(2), $slot));
        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($this->bookableDate(3), $slot));

        $this->assertSame(2, SlotBooking::query()->count());
        $this->assertSame([1, 1], SlotBooking::query()->pluck('booked_count')->all());
    }

    public function test_releasing_gives_the_place_back(): void
    {
        $slot = $this->slot(capacity: 1);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        DB::transaction(fn () => app(ReleaseSlotAction::class)->handle($date, $slot->id));

        $this->assertSame(0, SlotBooking::query()->firstOrFail()->booked_count);

        // The freed place is bookable again rather than lost.
        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_a_double_release_cannot_drive_the_counter_negative(): void
    {
        $slot = $this->slot(capacity: 2);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));
        DB::transaction(fn () => app(ReleaseSlotAction::class)->handle($date, $slot->id));
        DB::transaction(fn () => app(ReleaseSlotAction::class)->handle($date, $slot->id));

        $this->assertSame(0, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_available_slots_report_the_places_left(): void
    {
        $slot = $this->slot(capacity: 4);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        $availability = app(AvailableSlotsAction::class)->handle($date);

        $this->assertCount(1, $availability);
        $this->assertSame(3, $availability[0]->remaining());
        $this->assertTrue($availability[0]->isAvailable());
    }

    public function test_a_full_slot_is_still_listed_but_reports_unavailable(): void
    {
        $slot = $this->slot(capacity: 1);
        $date = $this->bookableDate();

        DB::transaction(fn () => app(ReserveSlotAction::class)->handle($date, $slot));

        $availability = app(AvailableSlotsAction::class)->handle($date);

        $this->assertCount(1, $availability);
        $this->assertSame(0, $availability[0]->remaining());
        $this->assertFalse($availability[0]->isAvailable());
    }

    public function test_inactive_slots_are_never_offered(): void
    {
        $this->slot(capacity: 5);
        DeliverySlot::factory()->inactive()->create();

        $this->assertCount(1, app(AvailableSlotsAction::class)->handle($this->bookableDate()));
    }
}
