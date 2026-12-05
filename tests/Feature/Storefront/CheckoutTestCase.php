<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use Florex\Cart\Models\Cart;
use Florex\Cart\Models\CartItem;
use Florex\Catalog\Models\Product;
use Florex\Catalog\Models\ProductVariant;
use Florex\Customers\Models\User;
use Florex\Delivery\Models\DeliverySlot;
use Florex\Delivery\Models\ServicePincode;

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

        // Without an active slot there are no selectable dates at all, which
        // is a different page - see CheckoutDeliveryDatesTest.
        DeliverySlot::factory()->withCapacity(10)->create();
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
    protected function guestCartWith(int $quantity = 1, int $pricePaise = 79500): Cart
    {
        $cart = Cart::factory()->guest()->create(['session_token' => 'my-token']);

        $this->lineOn($cart, $quantity, $pricePaise);
        $this->withSession(['florex.cart_token' => 'my-token']);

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
}
