<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Orders;

use Florex\Customers\Models\Address;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Models\Order;

/**
 * Quoting and placing.
 *
 * The rules themselves are proven in the Phase 1 domain tests; what is checked
 * here is that the API cannot talk the Action out of any of them, and that a
 * placed order is not yet a sale.
 */
class OrderPlacementTest extends OrderTestCase
{
    public function test_a_quote_prices_the_order_and_writes_nothing(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload())
            ->assertOk()
            ->assertJsonPath('data.subtotal.paise', 79500)
            ->assertJsonPath('data.delivery_charge.paise', 5000)
            ->assertJsonPath('data.total.paise', 84500)
            // Echoed so the client sends it straight back on placement.
            ->assertJsonPath('data.expected_total_paise', 84500);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_unserviceable_pincode_is_refused_at_quote(): void
    {
        [, $token] = $this->customerWithCart();

        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload(['pincode' => '400001']))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'PIN_NOT_SERVICEABLE');
    }

    public function test_a_date_inside_the_lead_time_is_refused(): void
    {
        [, $token] = $this->customerWithCart();

        // Today: rule 1 is advance pre-booking only.
        $this->asCustomer($token, 'POST', 'orders/quote', $this->quotePayload([
            'delivery_date' => $this->bookableDate(0)->format('d-m-Y'),
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'DATE_NOT_ELIGIBLE');
    }

    public function test_placing_creates_an_order_that_is_not_yet_a_sale(): void
    {
        [$user, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            // Rule 3: nothing happens until payment is verified server-side.
            ->assertJsonPath('data.status', OrderStatus::AwaitingConfirmation->value)
            ->assertJsonPath('data.payment_status', 'pending')
            ->assertJsonPath('data.is_awaiting_confirmation', false)
            ->assertJsonPath('data.totals.total.paise', 84500)
            ->assertJsonPath('data.recipient.name', 'Asha Kulkarni')
            ->assertJsonPath('data.items.0.unit_price.paise', 79500);

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'status' => OrderStatus::AwaitingConfirmation->value,
            'total_paise' => 84500,
        ]);
    }

    public function test_the_order_number_follows_the_fx_convention(): void
    {
        [, $token] = $this->customerWithCart(79500);

        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            ->json('data.order_number');

        $this->assertMatchesRegularExpression('/^FX\d+$/', (string) $number);
    }

    public function test_a_total_that_moved_since_the_quote_is_a_conflict(): void
    {
        [, $token, $variant] = $this->customerWithCart(79500);

        // The florist re-prices between the quote and the pay button.
        $variant->forceFill(['price_paise' => 99500])->save();

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            // 409, not 422: the state moved under the caller and they must
            // re-confirm. Rule 3 is prepaid, so the customer has to have
            // agreed to the amount being charged.
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'PRICE_CHANGED')
            ->assertJsonPath('error.expected_total.paise', 84500)
            ->assertJsonPath('error.actual_total.paise', 104500);

        // Rolled back inside the transaction - no half-placed order.
        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_expected_total_cannot_be_omitted(): void
    {
        [, $token] = $this->customerWithCart();

        // The Action accepts null and skips the check; the API never does.
        $payload = $this->orderPayload(84500);
        unset($payload['expected_total_paise']);

        $this->asCustomer($token, 'POST', 'orders', $payload)
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['errors' => ['expected_total_paise']]]);
    }

    public function test_an_empty_cart_cannot_be_placed(): void
    {
        [, $token] = $this->customerWithToken();

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(5000))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'CART_EMPTY');
    }

    public function test_a_full_slot_is_refused_at_placement(): void
    {
        $full = DeliverySlot::factory()->withCapacity(0)->create();
        [, $token] = $this->customerWithCart(79500);

        $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500, [
            'delivery_slot_id' => $full->id,
        ]))
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SLOT_UNAVAILABLE')
            ->assertJsonStructure(['error' => ['errors' => ['delivery_slot_id']]]);

        $this->assertSame(0, Order::query()->count());
    }

    public function test_the_recipient_is_snapshotted_and_a_later_address_edit_does_not_rewrite_it(): void
    {
        [$user, $token] = $this->customerWithCart(79500);

        $address = Address::query()->create([
            'user_id' => $user->id,
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => self::PINCODE,
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'is_default' => true,
        ]);

        $number = $this->asCustomer($token, 'POST', 'orders', $this->orderPayload(84500))
            ->assertCreated()
            ->json('data.order_number');

        // The customer later moves house and edits the saved address.
        ServicePincode::factory()->create(['pincode' => '411001']);
        $this->asCustomer($token, 'PATCH', "addresses/{$address->id}", [
            'label' => 'Old place',
            'recipient_name' => 'Someone Else',
            'recipient_phone' => '9800000000',
            'pincode' => '411001',
            'area' => 'Koregaon Park',
            'full_address' => '9 New Street, Pune',
        ])->assertOk();

        // Order history must be unchanged - the flowers were sent to the
        // address as it was.
        $this->asCustomer($token, 'GET', "orders/{$number}")
            ->assertOk()
            ->assertJsonPath('data.recipient.name', 'Asha Kulkarni')
            ->assertJsonPath('data.recipient.area', 'College Road')
            ->assertJsonPath('data.recipient.pincode', self::PINCODE);
    }
}
