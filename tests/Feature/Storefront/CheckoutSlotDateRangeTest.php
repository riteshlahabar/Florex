<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Support\Dates;
use Florex\Customers\Models\Address;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Models\Order;

/**
 * Web checkout with slots limited to a date range: a slot is offered only on
 * the dates its range covers, a date no slot runs on is not offered, and an
 * order for a slot outside its range is refused at placement.
 */
class CheckoutSlotDateRangeTest extends CheckoutTestCase
{
    public function test_a_date_no_slot_runs_on_is_not_offered(): void
    {
        DeliverySlot::query()->update([
            'available_from' => Dates::today()->addDays(4)->format('Y-m-d'),
            'available_until' => Dates::today()->addDays(6)->format('Y-m-d'),
        ]);
        $this->signedInCartWith();

        $this->get(route('checkout'))
            ->assertOk()
            ->assertDontSee((string) Dates::date(Dates::today()->addDays(3)))
            ->assertSee((string) Dates::date(Dates::today()->addDays(4)))
            ->assertSee((string) Dates::date(Dates::today()->addDays(6)))
            ->assertDontSee((string) Dates::date(Dates::today()->addDays(7)));
    }

    public function test_a_ranged_slot_is_listed_only_inside_its_range(): void
    {
        $this->signedInCartWith();
        $festival = Dates::today()->addDays(5);
        DeliverySlot::factory()->create([
            'label' => 'Zz Festival',
            'available_from' => $festival->format('Y-m-d'),
            'available_until' => $festival->format('Y-m-d'),
        ]);

        $this->get(route('checkout', ['delivery_date' => Dates::today()->addDays(3)->format('Y-m-d')]))
            ->assertOk()
            ->assertDontSee('Zz Festival');

        $this->get(route('checkout', ['delivery_date' => $festival->format('Y-m-d')]))
            ->assertOk()
            ->assertSee('Zz Festival');
    }

    public function test_an_order_for_a_slot_outside_its_range_is_refused(): void
    {
        $customer = $this->signIn();
        $this->cartFor($customer);
        $address = Address::query()->create($this->rawAddress($customer->id, ['is_default' => true]));

        // deliveryDate() is three days ahead; the slot starts on day five.
        DeliverySlot::query()->update([
            'available_from' => Dates::today()->addDays(5)->format('Y-m-d'),
            'available_until' => null,
        ]);

        $response = $this->from(route('checkout'))->placeOrder($address)->assertRedirect(route('checkout'));

        $response->assertSessionHasErrors();
        $this->assertStringContainsString('is not available on', implode(' ', session('errors')->all()));
        $this->assertSame(0, Order::query()->count());
    }
}
