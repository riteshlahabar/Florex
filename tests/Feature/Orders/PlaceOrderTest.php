<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Support\Dates;
use Carbon\CarbonImmutable;
use Florex\Cart\Exceptions\CartEmptyException;
use Florex\Cart\Exceptions\VariantUnavailableException;
use Florex\Cart\Models\Cart;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Delivery\Exceptions\DateNotEligibleException;
use Florex\Delivery\Exceptions\PinNotServiceableException;
use Florex\Delivery\Exceptions\SlotUnavailableException;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\SlotBooking;
use Florex\Orders\Actions\PlaceOrderAction;
use Florex\Orders\Data\PlaceOrderData;
use Florex\Orders\Enums\OrderStatus;
use Florex\Orders\Enums\PaymentStatus;
use Florex\Orders\Exceptions\PriceChangedException;
use Florex\Orders\Models\Order;
use Tests\Feature\DomainTestCase;

/**
 * Placement re-checks everything the client already checked, because between
 * the product page and the pay button a PIN can be deactivated, a slot can
 * fill, a price can move and a coupon can expire.
 */
class PlaceOrderTest extends DomainTestCase
{
    private User $user;

    private DeliverySlot $slot;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        // These orders are placed online, which needs keys to be configured.
        config(['services.razorpay.enabled' => true, 'services.razorpay.key_id' => 'rzp_test_fake', 'services.razorpay.key_secret' => 'fake-secret']);

        $this->user = User::factory()->create();
        $this->slot = $this->slot(capacity: 5);
        $this->variant = ProductVariant::factory()->pricedAt(79500)->create();
        $this->serviceablePincode('422001', 5000);
    }

    public function test_it_places_an_order_in_pending_payment(): void
    {
        $order = $this->place();

        $this->assertSame(OrderStatus::AwaitingConfirmation, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertNotNull($order->placed_at);
    }

    public function test_the_order_number_is_prefixed_fx_and_sequential(): void
    {
        $first = $this->place();
        $second = $this->place();

        $this->assertStringStartsWith('FX', $first->order_number);
        $this->assertSame(
            (int) substr($first->order_number, 2) + 1,
            (int) substr($second->order_number, 2)
        );
    }

    public function test_the_totals_are_computed_in_paise(): void
    {
        $order = $this->place(quantity: 2);

        $this->assertSame(159000, $order->subtotal_paise->paise);
        $this->assertSame(5000, $order->delivery_charge_paise->paise);
        $this->assertSame(0, $order->discount_paise->paise);
        $this->assertSame(164000, $order->total_paise->paise);
    }

    public function test_it_snapshots_the_product_details_onto_the_order_items(): void
    {
        $order = $this->place(quantity: 3);
        $item = $order->items()->firstOrFail();

        $this->assertSame($this->variant->product->name, $item->product_name);
        $this->assertSame($this->variant->name, $item->variant_name);
        $this->assertSame($this->variant->sku, $item->sku);
        $this->assertSame(3, $item->quantity);
        $this->assertSame(79500, $item->unit_price_paise->paise);
        $this->assertSame(238500, $item->line_total_paise->paise);
    }

    public function test_it_snapshots_the_delivery_address_onto_the_order(): void
    {
        $order = $this->place();

        $this->assertSame('422001', $order->pincode);
        $this->assertSame('College Road', $order->area);
        $this->assertSame('Priya Deshmukh', $order->recipient_name);
    }

    public function test_it_reprices_from_the_live_variant_not_the_cart_snapshot(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        // The price moves after the item was added to the cart.
        $this->variant->update(['price_paise' => 99900]);

        $order = app(PlaceOrderAction::class)->handle($cart, $this->data());

        $this->assertSame(99900, $order->subtotal_paise->paise);
    }

    public function test_it_records_the_opening_status_history_row(): void
    {
        $order = $this->place();
        $history = $order->statusHistory()->firstOrFail();

        $this->assertNull($history->from_status);
        $this->assertSame(OrderStatus::AwaitingConfirmation->value, $history->to_status);
    }

    public function test_it_takes_a_place_in_the_delivery_slot(): void
    {
        $this->place();

        $this->assertSame(1, SlotBooking::query()->firstOrFail()->booked_count);
    }

    public function test_an_unserviceable_pincode_is_refused(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        $this->expectException(PinNotServiceableException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data(pincode: '411001'));
    }

    public function test_a_date_inside_the_lead_time_is_refused(): void
    {
        $this->setSettings(['delivery.min_lead_days' => '2']);
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        $this->expectException(DateNotEligibleException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data(date: Dates::today()->addDay()));
    }

    public function test_a_full_slot_is_refused(): void
    {
        SlotBooking::query()->create([
            'date' => $this->bookableDate()->format('Y-m-d'),
            'delivery_slot_id' => $this->slot->id,
            'booked_count' => 5,
        ]);

        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        $this->expectException(SlotUnavailableException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data());
    }

    public function test_an_empty_cart_is_refused(): void
    {
        $cart = Cart::factory()->create(['user_id' => $this->user->id]);

        $this->expectException(CartEmptyException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data());
    }

    public function test_a_deactivated_variant_is_refused(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);
        $this->variant->update(['is_active' => false]);

        $this->expectException(VariantUnavailableException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data());
    }

    public function test_a_total_that_moved_since_the_quote_is_refused(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        // The customer agreed to 84500: 79500 + 5000 delivery.
        $this->variant->update(['price_paise' => 99900]);

        $this->expectException(PriceChangedException::class);

        app(PlaceOrderAction::class)->handle($cart, $this->data(expectedTotalPaise: 84500));
    }

    public function test_a_matching_expected_total_is_accepted(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);

        $order = app(PlaceOrderAction::class)->handle($cart, $this->data(expectedTotalPaise: 84500));

        $this->assertSame(84500, $order->total_paise->paise);
    }

    public function test_a_refused_placement_leaves_no_order_and_no_held_slot(): void
    {
        $cart = $this->cartWith($this->variant, 1, $this->user->id);
        $this->variant->update(['price_paise' => 99900]);

        try {
            app(PlaceOrderAction::class)->handle($cart, $this->data(expectedTotalPaise: 84500));
        } catch (PriceChangedException) {
            // expected
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, (int) SlotBooking::query()->sum('booked_count'));
    }

    private function place(int $quantity = 1): Order
    {
        $cart = $this->cartWith($this->variant, $quantity, $this->user->id);

        return app(PlaceOrderAction::class)->handle($cart, $this->data());
    }

    private function data(
        string $pincode = '422001',
        ?CarbonImmutable $date = null,
        ?int $expectedTotalPaise = null,
    ): PlaceOrderData {
        return new PlaceOrderData(
            userId: $this->user->id,
            cartId: 0,
            deliveryDate: $date ?? $this->bookableDate(),
            deliverySlotId: $this->slot->id,
            recipientName: 'Priya Deshmukh',
            recipientPhone: '9876543210',
            pincode: $pincode,
            area: 'College Road',
            landmark: null,
            fullAddress: '12 Rose Villa, College Road, Nashik',
            expectedTotalPaise: $expectedTotalPaise,
        );
    }
}
