<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Support\Dates;
use Florex\Delivery\Models\DeliveryBlackoutDate;
use Florex\Delivery\Models\DeliverySlot;

/**
 * Which delivery dates the checkout page offers - business rule 1 as the
 * customer meets it.
 *
 * Advance pre-booking only: the date list is the Action's answer, not a free
 * date picker, so the minimum lead time, the maximum advance window and
 * blackout dates are all already applied by the time the page renders. A page
 * that offered tomorrow when the lead time is two days is a promise FLOREX
 * cannot keep.
 *
 * Asserted as the rendered `dd-mm-yyyy` strings, because that is what the
 * customer picks from. The underlying window maths has its own unit coverage
 * in `tests/Feature/Delivery/DeliveryWindowTest`; what is unproven until here
 * is that the page shows what the Action decided.
 *
 * This is the surface the forthcoming delivery admin writes to - slots and
 * their `is_active` flag, and blackout dates - so these are the guards that
 * catch an admin change emptying the checkout.
 */
class CheckoutDeliveryDatesTest extends CheckoutTestCase
{
    public function test_the_earliest_date_offered_respects_the_minimum_lead_time(): void
    {
        $this->signedInCartWith();

        $tomorrow = (string) Dates::date(Dates::today()->addDay());
        $earliest = (string) Dates::date(Dates::today()->addDays(2));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee($earliest)
            // min_lead_days is 2, so tomorrow is not bookable.
            ->assertDontSee($tomorrow);
    }

    public function test_the_latest_date_offered_respects_the_advance_window(): void
    {
        $this->signedInCartWith();

        $latest = (string) Dates::date(Dates::today()->addDays(10));
        $beyond = (string) Dates::date(Dates::today()->addDays(11));

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee($latest)
            ->assertDontSee($beyond);
    }

    public function test_a_blackout_date_is_not_offered(): void
    {
        $this->signedInCartWith();

        $blackedOut = Dates::today()->addDays(3);

        DeliveryBlackoutDate::query()->create([
            'date' => $blackedOut->format('Y-m-d'),
            'reason' => 'Market holiday',
        ]);

        $response = $this->get(route('checkout'))->assertOk();

        $response->assertDontSee((string) Dates::date($blackedOut));
        // The surrounding days are still bookable - a blackout removes one
        // date, it does not close the window.
        $response->assertSee((string) Dates::date($blackedOut->subDay()));
        $response->assertSee((string) Dates::date($blackedOut->addDay()));
    }

    /**
     * With no active slot there is no date to offer at all, and the page says
     * so rather than rendering an empty list under a heading.
     *
     * The state is one admin toggle away: slots carry `is_active`, so turning
     * the last one off closes checkout for every customer. Saying "contact
     * FLOREX" is the difference between a customer phoning and a customer
     * leaving.
     */
    public function test_no_active_slot_means_no_dates_and_the_page_says_so(): void
    {
        // The base case creates one active slot; this is the only suite that
        // wants it gone.
        DeliverySlot::query()->update(['is_active' => false]);

        $this->signedInCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertSee('No delivery dates are available at the moment.')
            ->assertDontSee('Time slots are shown for the date you choose');
    }

    /**
     * The counterpart: with a slot active, the page offers dates and explains
     * why slots are not listed next to them. A test suite that only proved the
     * empty state would pass against a checkout that never offered anything.
     */
    public function test_an_active_slot_means_dates_are_offered(): void
    {
        $this->signedInCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertDontSee('No delivery dates are available at the moment.')
            ->assertSee('Time slots are shown for the date you choose');
    }
}
