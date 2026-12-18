<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use App\Support\Dates;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Models\Order;

/**
 * The API answers slots with a date range exactly as web checkout does - both
 * delegate to the same Actions: dates and slots are offered only inside a
 * slot's range, and placement outside it is refused.
 */
class SlotDateRangeApiTest extends OrderTestCase
{
    public function test_dates_are_offered_only_where_a_slot_runs(): void
    {
        $this->slot->update([
            'available_from' => Dates::today()->addDays(4)->format('Y-m-d'),
            'available_until' => Dates::today()->addDays(6)->format('Y-m-d'),
        ]);

        $iso = array_column($this->getJson($this->url('delivery/dates'))->assertOk()->json('data'), 'iso');

        $this->assertSame([
            Dates::today()->addDays(4)->format('Y-m-d'),
            Dates::today()->addDays(5)->format('Y-m-d'),
            Dates::today()->addDays(6)->format('Y-m-d'),
        ], $iso);
    }

    public function test_a_ranged_slot_is_listed_only_inside_its_range(): void
    {
        $festival = Dates::today()->addDays(5);
        $ranged = DeliverySlot::factory()->create([
            'available_from' => $festival->format('Y-m-d'),
            'available_until' => $festival->format('Y-m-d'),
        ]);

        $outside = $this->getJson($this->url('delivery/slots?date='.Dates::date($festival->addDay())))->assertOk();
        $this->assertSame([$this->slot->id], array_column($outside->json('data'), 'slot_id'));

        $inside = $this->getJson($this->url('delivery/slots?date='.Dates::date($festival)))->assertOk();
        $this->assertEqualsCanonicalizing([$this->slot->id, $ranged->id], array_column($inside->json('data'), 'slot_id'));
    }

    public function test_an_order_outside_the_slots_range_is_refused(): void
    {
        [, $token] = $this->customerWithCart(79500);

        // bookableDate() is five days ahead; the slot ends on day four.
        $this->slot->update(['available_until' => Dates::today()->addDays(4)->format('Y-m-d')]);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_UNAVAILABLE')
            ->assertJsonPath(
                'error.errors.delivery_slot_id.0',
                "The {$this->slot->label} slot is not available on ".Dates::date($this->bookableDate()).'. Please choose another slot or date.',
            );

        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_order_inside_the_slots_range_is_placed(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $this->slot->update([
            'available_from' => $this->bookableDate()->format('Y-m-d'),
            'available_until' => $this->bookableDate()->format('Y-m-d'),
        ]);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))->assertCreated();

        $this->assertSame(1, Order::query()->count());
    }
}
