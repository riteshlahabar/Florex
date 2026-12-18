<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Enums\PaymentMethod;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\TooManyOpenOrdersException;
use Florex\Orders\Models\Order;
use Florex\Orders\Support\PaymentMethods;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\DomainTestCase;

/**
 * M3: order placement is throttled and capped; M4: online payment is not
 * offered on keys alone.
 */
class OrderPlacementLimitsTest extends DomainTestCase
{
    private User $user;

    private DeliverySlot $slot;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->slot = $this->slot(capacity: 20);
        $this->variant = ProductVariant::factory()->pricedAt(79500)->create();
        $this->serviceablePincode('422001', 5000);
    }

    public function test_a_customer_cannot_hold_more_unsettled_orders_than_the_cap(): void
    {
        $this->setSettings(['orders.max_open_per_customer' => '2']);

        $this->place();
        $this->place();

        try {
            $this->place();
            $this->fail('A third unsettled order was placed.');
        } catch (TooManyOpenOrdersException $e) {
            $this->assertSame('TOO_MANY_OPEN_ORDERS', $e->errorCode());
            $this->assertStringContainsString('2 orders waiting', $e->getMessage());
        }

        $this->assertSame(2, Order::query()->count());
    }

    public function test_a_settled_order_frees_its_place_under_the_cap(): void
    {
        $this->setSettings(['orders.max_open_per_customer' => '1']);

        $this->place()->forceFill(['payment_status' => PaymentStatus::Paid])->save();

        $this->place();

        $this->assertSame(2, Order::query()->count());
    }

    public function test_the_cap_defaults_to_three(): void
    {
        foreach (range(1, 3) as $i) {
            $this->place();
        }

        $this->expectException(TooManyOpenOrdersException::class);
        $this->place();
    }

    public function test_api_order_placement_is_throttled_per_customer(): void
    {
        Sanctum::actingAs($this->user);

        foreach (range(1, 5) as $i) {
            $this->postJson('/api/v1/orders', [])->assertStatus(422);
        }

        $this->postJson('/api/v1/orders', [])->assertStatus(429);
    }

    public function test_web_checkout_is_throttled_per_customer(): void
    {
        $this->actingAs($this->user);

        foreach (range(1, 5) as $i) {
            $this->assertNotSame(429, $this->post(route('checkout.store'), [])->status());
        }

        $this->post(route('checkout.store'), [])->assertStatus(429);
    }

    public function test_online_payment_needs_the_enabled_flag_as_well_as_keys(): void
    {
        config(['services.razorpay.key_id' => 'rzp_test_fake', 'services.razorpay.key_secret' => 'fake']);

        config(['services.razorpay.enabled' => false]);
        $this->assertFalse(app(PaymentMethods::class)->isAvailable(PaymentMethod::Razorpay));

        config(['services.razorpay.enabled' => true]);
        $this->assertTrue(app(PaymentMethods::class)->isAvailable(PaymentMethod::Razorpay));
    }

    private function place(): Order
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        return app(PlaceOrderAction::class)->handle($cart, new PlaceOrderData(
            userId: $this->user->id,
            cartId: 0,
            deliveryDate: $this->bookableDate(),
            deliverySlotId: $this->slot->id,
            recipientName: 'Priya Deshmukh',
            recipientPhone: '9876543210',
            pincode: '422001',
            area: 'College Road',
            landmark: null,
            fullAddress: '12 Rose Villa, College Road, Nashik',
            paymentMethod: PaymentMethod::Cod,
        ));
    }
}
