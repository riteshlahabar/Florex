<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\Address;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeRazorpay;

/**
 * Shared scaffolding for the checkout suites, following the same pattern as
 * `tests/Feature/Api/Cart/CartTestCase`.
 *
 * Every customer-visible string the checkout page reads is set to a sentinel
 * here rather than seeded, so an assertion cannot drift when an admin edits
 * the copy - and the delivery window is stated outright, because business
 * rule 1 is the thing under test rather than a background condition.
 */
abstract class CheckoutTestCase extends StorefrontTestCase
{
    protected FakeRazorpay $razorpay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setSettings([
            'delivery.min_lead_days' => '2',
            'delivery.max_advance_days' => '10',
            'delivery.default_charge_paise' => '5000',
            'checkout.notice_text' => 'SENTINEL-advance-booking-only',
            'checkout.prepaid_notice' => 'SENTINEL-prepaid-only',
            'checkout.confirmation_notice' => 'SENTINEL-florex-confirms',
            'checkout.payment_methods' => (string) json_encode([
                'upi' => 'SENTINEL-UPI',
                'card' => 'SENTINEL-Card',
            ]),
        ]);

        $this->razorpay = FakeRazorpay::install();

        // Without an active slot there are no selectable dates at all, which
        // is a different page - see CheckoutDeliveryDatesTest.
        DeliverySlot::factory()->withCapacity(10)->create();

        if (DB::table('order_number_sequence')->count() === 0) {
            DB::table('order_number_sequence')->insert(['next_value' => 10001]);
        }

        ServicePincode::factory()->create(['pincode' => '422001']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function rawAddress(int $userId, array $overrides = []): array
    {
        return [
            'user_id' => $userId,
            'label' => 'Home',
            'recipient_name' => 'Asha Kulkarni',
            'recipient_phone' => '9822001100',
            'pincode' => '422001',
            'area' => 'College Road',
            'full_address' => '12 Rose Villa, College Road, Nashik',
            'is_default' => false,
            ...$overrides,
        ];
    }

    /**
     * A guest cart, plus the session token the controller resolves it from.
     */
    protected function signedInCartWith(int $quantity = 1, int $pricePaise = 79500): Cart
    {
        $cart = Cart::factory()->create(['user_id' => $this->signIn()->id]);

        $this->lineOn($cart, $quantity, $pricePaise);

        return $cart;
    }

    protected function cartFor(User $customer): Cart
    {
        $cart = Cart::factory()->create(['user_id' => $customer->id]);

        $this->lineOn($cart, 1, 79500);

        return $cart;
    }

    protected function lineOn(Cart $cart, int $quantity, int $pricePaise): CartItem
    {
        $product = Product::factory()->create(['name' => 'Crimson Roses']);

        return CartItem::factory()->create([
            'cart_id' => $cart->id,
            'product_variant_id' => ProductVariant::factory()->for($product)->create(),
            'quantity' => $quantity,
            'unit_price_paise' => $pricePaise,
        ]);
    }

    /** The whole form, as the browser posts it. */
    protected function placeOrder(Address $address, int $total = 84500): TestResponse
    {
        return $this->post(route('checkout.store'), $this->checkoutPayload($address, $total));
    }

    /** @return array<string, mixed> */
    protected function checkoutPayload(Address $address, int $total): array
    {
        return [
            'address_id' => $address->id,
            'delivery_date' => $this->deliveryDate(),
            'slot_id' => $this->slotId(),
            'payment_method' => 'razorpay',
            'expected_total_paise' => $total,
        ];
    }

    /** Online payment, the only method, is open only while Razorpay is set up. */
    protected function setRazorpay(bool $open): void
    {
        config([
            'services.razorpay.enabled' => true,
            'services.razorpay.key_id' => $open ? 'rzp_test_fake' : null,
            'services.razorpay.key_secret' => $open ? 'fake-secret' : null,
        ]);
    }

    protected function deliveryDate(): string
    {
        return now('Asia/Kolkata')->addDays(3)->format('Y-m-d');
    }

    protected function slotId(): int
    {
        return DeliverySlot::query()->firstOrFail()->id;
    }
}
