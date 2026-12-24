<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront\Livewire;

use App\Support\Dates;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Http\Livewire\Storefront\CheckoutForm;
use Livewire\Livewire;
use Tests\Feature\Storefront\CheckoutTestCase;

/**
 * Checkout's date-then-slot step: a chosen date loads its live slots, a sold
 * out slot is shown but cannot be picked, and only an offered date counts.
 */
class CheckoutFormTest extends CheckoutTestCase
{
    public function test_choosing_a_date_loads_its_slots_with_sold_out_ones_disabled(): void
    {
        $iso = Dates::today()->addDays(3)->format('Y-m-d');
        $full = DeliverySlot::factory()->withCapacity(1)->create(['label' => 'Zz Evening']);
        SlotBooking::query()->create(['date' => $iso, 'delivery_slot_id' => $full->id, 'booked_count' => 1]);

        Livewire::test(CheckoutForm::class, ['dates' => $this->offered($iso)])
            ->assertSee('Choose a date first')
            ->set('deliveryDate', $iso)
            ->assertSee('Choose a time slot')
            ->assertSeeHtml('disabled>')
            ->assertSee('Zz Evening - sold out');
    }

    public function test_a_date_that_was_not_offered_is_dropped(): void
    {
        $offered = Dates::today()->addDays(3)->format('Y-m-d');

        Livewire::test(CheckoutForm::class, ['dates' => $this->offered($offered)])
            ->set('deliveryDate', Dates::today()->addDays(30)->format('Y-m-d'))
            ->assertSet('deliveryDate', '')
            ->assertSee('Choose a date first');
    }

    public function test_without_js_the_get_round_trip_renders_the_slots(): void
    {
        $this->signedInCartWith();
        $iso = Dates::today()->addDays(3)->format('Y-m-d');
        DeliverySlot::factory()->withCapacity(5)->create(['label' => 'Zz Morning']);

        $this->get(route('checkout', ['delivery_date' => $iso]))
            ->assertOk()
            ->assertSee('Zz Morning');
    }

    /**
     * @return array<int, array{date: string, iso: string}>
     */
    private function offered(string $iso): array
    {
        return [['date' => (string) Dates::date($iso), 'iso' => $iso]];
    }
}
