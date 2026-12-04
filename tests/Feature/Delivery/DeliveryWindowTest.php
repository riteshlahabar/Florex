<?php

declare(strict_types=1);

namespace Tests\Feature\Delivery;

use App\Support\Dates;
use Florex\Delivery\Actions\AvailableDatesAction;
use Florex\Delivery\Actions\ValidateDeliveryDateAction;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Models\SlotBooking;
use Tests\Feature\DomainTestCase;

/**
 * Business rule 1: advance pre-booking only. A delivery date must respect the
 * configured minimum lead time and maximum advance window, and must not be a
 * blackout date. All of it is decided on the IST calendar.
 */
class DeliveryWindowTest extends DomainTestCase
{
    public function test_today_is_refused_when_a_lead_time_is_configured(): void
    {
        $this->setSettings(['delivery.min_lead_days' => '1']);

        $this->expectException(DateNotEligibleException::class);

        app(ValidateDeliveryDateAction::class)->handle(Dates::today());
    }

    public function test_a_date_inside_the_lead_time_is_refused(): void
    {
        $this->setSettings(['delivery.min_lead_days' => '3']);

        $this->expectException(DateNotEligibleException::class);

        app(ValidateDeliveryDateAction::class)->handle(Dates::today()->addDays(2));
    }

    public function test_the_first_date_past_the_lead_time_is_accepted(): void
    {
        $this->setSettings(['delivery.min_lead_days' => '3']);

        $date = Dates::today()->addDays(3);

        $this->assertTrue(
            app(ValidateDeliveryDateAction::class)->handle($date)->isSameDay($date)
        );
    }

    public function test_a_date_beyond_the_advance_window_is_refused(): void
    {
        $this->setSettings(['delivery.max_advance_days' => '30']);

        $this->expectException(DateNotEligibleException::class);

        app(ValidateDeliveryDateAction::class)->handle(Dates::today()->addDays(31));
    }

    public function test_the_last_date_of_the_advance_window_is_accepted(): void
    {
        $this->setSettings(['delivery.max_advance_days' => '30']);

        $date = Dates::today()->addDays(30);

        $this->assertTrue(
            app(ValidateDeliveryDateAction::class)->handle($date)->isSameDay($date)
        );
    }

    public function test_a_blackout_date_is_refused_even_inside_the_window(): void
    {
        $date = Dates::today()->addDays(5);

        DeliveryBlackoutDate::query()->create([
            'date' => $date->format('Y-m-d'),
            'reason' => 'Holiday - market closed',
        ]);

        $this->expectException(DateNotEligibleException::class);

        app(ValidateDeliveryDateAction::class)->handle($date);
    }

    public function test_available_dates_span_the_configured_window_only(): void
    {
        $this->setSettings([
            'delivery.min_lead_days' => '2',
            'delivery.max_advance_days' => '6',
        ]);
        $this->slot();

        $dates = app(AvailableDatesAction::class)->handle();

        $this->assertCount(5, $dates);
        $this->assertSame(Dates::today()->addDays(2)->format('Y-m-d'), $dates[0]['iso']);
        $this->assertSame(Dates::today()->addDays(6)->format('Y-m-d'), $dates[4]['iso']);
    }

    public function test_available_dates_are_formatted_dd_mm_yyyy(): void
    {
        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '1',
        ]);
        $this->slot();

        $dates = app(AvailableDatesAction::class)->handle();

        $this->assertSame((string) Dates::date(Dates::today()->addDay()), $dates[0]['date']);
        $this->assertMatchesRegularExpression('/^\d{2}-\d{2}-\d{4}$/', $dates[0]['date']);
    }

    public function test_available_dates_exclude_blackout_dates(): void
    {
        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '3',
        ]);
        $this->slot();

        $blackedOut = Dates::today()->addDays(2);
        DeliveryBlackoutDate::query()->create([
            'date' => $blackedOut->format('Y-m-d'),
            'reason' => 'Holiday',
        ]);

        $isoDates = array_column(app(AvailableDatesAction::class)->handle(), 'iso');

        $this->assertNotContains($blackedOut->format('Y-m-d'), $isoDates);
        $this->assertCount(2, $isoDates);
    }

    public function test_a_date_whose_every_slot_is_full_is_not_offered(): void
    {
        $this->setSettings([
            'delivery.min_lead_days' => '1',
            'delivery.max_advance_days' => '2',
        ]);
        $slot = $this->slot(capacity: 2);

        $full = Dates::today()->addDay();
        SlotBooking::query()->create([
            'date' => $full->format('Y-m-d'),
            'delivery_slot_id' => $slot->id,
            'booked_count' => 2,
        ]);

        $isoDates = array_column(app(AvailableDatesAction::class)->handle(), 'iso');

        $this->assertNotContains($full->format('Y-m-d'), $isoDates);
        $this->assertContains(Dates::today()->addDays(2)->format('Y-m-d'), $isoDates);
    }

    public function test_no_dates_are_offered_when_no_slot_is_configured(): void
    {
        $this->assertSame([], app(AvailableDatesAction::class)->handle());
    }
}
